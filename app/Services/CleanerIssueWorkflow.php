<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Cleaner;
use App\Models\CleanerAssignment;
use App\Models\CleanerIssue;
use App\Models\CleanerIssueUpdate;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class CleanerIssueWorkflow
{
    public function __construct(private AssignmentChecklistWorkflow $checklists) {}

    private const TRANSITIONS = [
        'pending' => ['reviewing', 'waiting_customer', 'rescheduled', 'resolved', 'rejected', 'cancelled'],
        'reviewing' => ['waiting_customer', 'rescheduled', 'resolved', 'rejected', 'cancelled'],
        'waiting_customer' => ['reviewing', 'rescheduled', 'resolved', 'rejected', 'cancelled'],
        'rescheduled' => ['reviewing', 'resolved', 'cancelled'],
    ];

    public function create(
        CleanerAssignment $assignment,
        Cleaner $cleaner,
        array $data,
        ?UploadedFile $evidence
    ): CleanerIssue {
        $path = $evidence?->store('cleaner-issues/'.$assignment->getKey(), 'local');
        if ($evidence && (! is_string($path) || $path === '')) {
            throw new RuntimeException('Bukti laporan kendala gagal disimpan.');
        }

        try {
            return DB::transaction(function () use ($assignment, $cleaner, $data, $path) {
                $lockedAssignment = CleanerAssignment::query()
                    ->whereKey($assignment->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ((int) $lockedAssignment->cleaner_id !== (int) $cleaner->getKey()) {
                    abort(404);
                }

                if (! in_array($lockedAssignment->status, ['menunggu', 'dikerjakan'], true)) {
                    throw ValidationException::withMessages([
                        'assignment' => 'Laporan hanya dapat dibuat untuk tugas yang masih aktif.',
                    ]);
                }

                $issue = CleanerIssue::create([
                    'assignment_id' => $lockedAssignment->getKey(),
                    'cleaner_id' => $cleaner->getKey(),
                    'issue_type' => $data['issue_type'],
                    'description' => $data['description'],
                    'evidence_path' => $path,
                ]);
                CleanerIssueUpdate::create([
                    'cleaner_issue_id' => $issue->getKey(),
                    'status' => 'pending',
                    'response' => 'Laporan kendala diterima.',
                    'created_at' => now(),
                ]);

                return $issue->fresh(['assignment.order', 'updates']);
            });
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }
    }

    public function review(
        CleanerIssue $issue,
        Admin $admin,
        string $status,
        string $response,
        array $actions = []
    ): CleanerIssue {
        return DB::transaction(function () use ($issue, $admin, $status, $response, $actions) {
            $lockedIssue = CleanerIssue::query()->lockForUpdate()->findOrFail($issue->getKey());

            if (! in_array($status, self::TRANSITIONS[$lockedIssue->status] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Perubahan status laporan tidak sesuai alur penanganan.',
                ]);
            }

            $assignment = CleanerAssignment::query()
                ->lockForUpdate()
                ->findOrFail($lockedIssue->assignment_id);
            $order = $assignment->order()->lockForUpdate()->firstOrFail();
            $replacementCleanerId = $actions['replacement_cleaner_id'] ?? null;
            $resolutionAction = $actions['resolution_action'] ?? 'none';
            $hasScheduleChange = isset($actions['booking_date']) || isset($actions['booking_time']);
            $hasOperationalChange = $replacementCleanerId || $hasScheduleChange || $resolutionAction !== 'none';
            $auditMetadata = [];

            if (($replacementCleanerId || $hasScheduleChange) && $status !== 'rescheduled') {
                throw ValidationException::withMessages([
                    'status' => 'Perubahan jadwal atau Cleaner hanya dapat disimpan dengan status dijadwalkan ulang.',
                ]);
            }
            if ($resolutionAction !== 'none' && $status !== 'cancelled') {
                throw ValidationException::withMessages([
                    'status' => 'Pembatalan penugasan/pesanan harus menggunakan status laporan dibatalkan.',
                ]);
            }
            if ($hasOperationalChange && in_array($order->status, ['selesai', 'dibatalkan'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Tugas atau pesanan sudah ditutup dan tidak dapat dijadwalkan ulang atau dibatalkan.',
                ]);
            }
            if (($replacementCleanerId || $hasScheduleChange || $resolutionAction === 'cancel_assignment')
                && ($assignment->status !== 'menunggu' || $order->status !== 'dikonfirmasi')) {
                throw ValidationException::withMessages([
                    'status' => 'Petugas atau jadwal hanya dapat diubah sebelum pekerjaan dimulai.',
                ]);
            }

            if ($hasScheduleChange) {
                $auditMetadata['schedule'] = [
                    'booking_date' => [
                        'from' => $order->booking_date?->toDateString(),
                        'to' => $actions['booking_date'],
                    ],
                    'booking_time' => [
                        'from' => $order->booking_time,
                        'to' => $actions['booking_time'],
                    ],
                ];
                $order->update([
                    'booking_date' => $actions['booking_date'],
                    'booking_time' => $actions['booking_time'],
                ]);
            }

            if ($replacementCleanerId) {
                $replacementCleaner = Cleaner::query()
                    ->with('user')
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->findOrFail($replacementCleanerId);
                if ($replacementCleaner->user?->role !== 'cleaner') {
                    throw ValidationException::withMessages([
                        'replacement_cleaner_id' => 'Akun yang dipilih bukan Cleaner aktif.',
                    ]);
                }
                if ((int) $replacementCleaner->getKey() === (int) $assignment->cleaner_id) {
                    throw ValidationException::withMessages([
                        'replacement_cleaner_id' => 'Pilih Cleaner lain untuk penugasan ulang.',
                    ]);
                }
                $anotherActiveAssignment = CleanerAssignment::query()
                    ->where('order_id', $order->getKey())
                    ->where('id', '!=', $assignment->getKey())
                    ->whereIn('status', ['menunggu', 'dikerjakan'])
                    ->exists();
                if ($anotherActiveAssignment) {
                    throw ValidationException::withMessages([
                        'replacement_cleaner_id' => 'Pesanan sudah memiliki penugasan aktif lainnya.',
                    ]);
                }

                $assignment->update(['status' => 'dibatalkan']);
                $assignment->statusHistory()->create([
                    'status' => 'dibatalkan',
                    'changed_at' => now(),
                    'notes' => 'Penugasan dialihkan oleh Admin melalui laporan kendala #'.$lockedIssue->getKey().'.',
                ]);
                $replacement = CleanerAssignment::create([
                    'order_id' => $order->getKey(),
                    'cleaner_id' => $replacementCleaner->getKey(),
                    'assigned_by' => $admin->getKey(),
                    'assigned_at' => now(),
                    'status' => 'menunggu',
                    'notes' => 'Penugasan ulang melalui laporan kendala #'.$lockedIssue->getKey().'.',
                ]);
                $replacement->statusHistory()->create([
                    'status' => 'menunggu',
                    'changed_at' => now(),
                    'notes' => 'Penugasan ulang oleh Admin.',
                ]);
                $this->checklists->snapshot($replacement);
                $auditMetadata['replacement_cleaner'] = [
                    'id' => $replacementCleaner->getKey(),
                    'name' => $replacementCleaner->name,
                    'assignment_id' => $replacement->getKey(),
                ];
            } elseif ($resolutionAction === 'cancel_assignment') {
                $this->cancelAssignment($assignment, 'Penugasan dibatalkan oleh Admin melalui laporan kendala #'.$lockedIssue->getKey().'.');
            } elseif ($resolutionAction === 'cancel_order') {
                $order->update(['status' => 'dibatalkan']);
                $activeAssignments = CleanerAssignment::query()
                    ->where('order_id', $order->getKey())
                    ->whereIn('status', ['menunggu', 'dikerjakan'])
                    ->lockForUpdate()
                    ->get();
                foreach ($activeAssignments as $activeAssignment) {
                    $this->cancelAssignment($activeAssignment, 'Pesanan dibatalkan oleh Admin melalui laporan kendala #'.$lockedIssue->getKey().'.');
                }
            }
            if ($resolutionAction !== 'none') {
                $auditMetadata['resolution_action'] = $resolutionAction;
            }

            $lockedIssue->update([
                'status' => $status,
                'admin_response' => $response,
                'handled_by' => $admin->getKey(),
                'resolved_at' => $status === 'resolved' ? now() : null,
            ]);
            CleanerIssueUpdate::create([
                'cleaner_issue_id' => $lockedIssue->getKey(),
                'admin_id' => $admin->getKey(),
                'status' => $status,
                'response' => $response,
                'metadata' => $auditMetadata ?: null,
                'created_at' => now(),
            ]);

            return $lockedIssue->fresh(['assignment.order', 'cleaner', 'updates']);
        });
    }

    private function cancelAssignment(CleanerAssignment $assignment, string $note): void
    {
        if (! in_array($assignment->status, ['menunggu', 'dikerjakan'], true)) {
            return;
        }

        $assignment->update(['status' => 'dibatalkan']);
        $assignment->statusHistory()->create([
            'status' => 'dibatalkan',
            'changed_at' => now(),
            'notes' => $note,
        ]);
    }
}
