<?php

namespace App\Services;

use App\Models\CleanerAssignment;
use App\Models\CleanerCompensationSetting;
use App\Models\CleanerHonorarium;
use App\Models\TaskPhoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class CleanerTaskWorkflow
{
    public function __construct(private CleanerWalletService $wallets) {}

    public function transition(CleanerAssignment $assignment, string $nextStatus, ?string $notes): CleanerAssignment
    {
        return DB::transaction(function () use ($assignment, $nextStatus, $notes) {
            $order = $assignment->order()
                ->lockForUpdate()
                ->firstOrFail();
            $currentAssignment = CleanerAssignment::query()
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->findOrFail($assignment->getKey());

            $allowedTransitions = [
                'menunggu' => ['dikerjakan'],
                'dikerjakan' => ['selesai'],
            ];

            if (! in_array($nextStatus, $allowedTransitions[$currentAssignment->status] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Perubahan status tugas tidak sesuai urutan pengerjaan.',
                ]);
            }

            $expectedOrderStatus = $nextStatus === 'dikerjakan' ? 'dikonfirmasi' : 'dikerjakan';
            if ($order->status !== $expectedOrderStatus) {
                throw ValidationException::withMessages([
                    'status' => 'Status pesanan tidak mengizinkan perubahan progres ini.',
                ]);
            }

            $requiredPhotoType = $nextStatus === 'dikerjakan' ? 'before' : 'after';
            if (! $currentAssignment->photos()->where('photo_type', $requiredPhotoType)->exists()) {
                throw ValidationException::withMessages([
                    'status' => $requiredPhotoType === 'before'
                        ? 'Unggah foto kondisi sebelum pekerjaan terlebih dahulu.'
                        : 'Unggah foto kondisi sesudah pekerjaan terlebih dahulu.',
                ]);
            }

            $currentAssignment->update(['status' => $nextStatus]);
            $currentAssignment->statusHistory()->create([
                'status' => $nextStatus,
                'changed_at' => now(),
                'notes' => $notes,
            ]);
            $order->update(['status' => $nextStatus === 'dikerjakan' ? 'dikerjakan' : 'selesai']);

            if ($nextStatus === 'selesai') {
                if ($order->user_id && ! $order->is_free && ! $order->points_awarded) {
                    $order->user->awardPoints(10);
                    $order->update(['points_awarded' => true]);
                }

                $service = $order->service()->firstOrFail();
                $servicePrice = $order->service_price_snapshot ?? $service->price;
                $settings = CleanerCompensationSetting::current();
                $cleanerPercentage = $order->cleaner_percentage_snapshot ?? $settings->cleaner_percentage;
                $companyPercentage = $order->company_percentage_snapshot ?? $settings->company_percentage;
                $cleanerAmount = intdiv($servicePrice * $cleanerPercentage, 100);

                $honorarium = CleanerHonorarium::firstOrCreate(
                    ['assignment_id' => $currentAssignment->getKey()],
                    [
                        'order_id' => $order->getKey(),
                        'cleaner_id' => $currentAssignment->cleaner_id,
                        'service_price' => $servicePrice,
                        'cleaner_percentage' => $cleanerPercentage,
                        'cleaner_amount' => $cleanerAmount,
                        'company_amount' => $servicePrice - $cleanerAmount,
                        'payment_status' => 'pending',
                    ]
                );
                $this->wallets->recordPendingHonor($honorarium);
            }

            return $currentAssignment->fresh(['order.service', 'photos', 'statusHistory']);
        });
    }

    public function uploadPhoto(CleanerAssignment $assignment, string $photoType, UploadedFile $photo): TaskPhoto
    {
        $path = $photo->store('cleaner-tasks/'.$assignment->getKey(), 'local');

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Dokumentasi foto gagal disimpan.');
        }

        try {
            return DB::transaction(function () use ($assignment, $photoType, $path) {
                $order = $assignment->order()->lockForUpdate()->firstOrFail();
                $lockedAssignment = CleanerAssignment::query()
                    ->where('order_id', $order->id)
                    ->lockForUpdate()
                    ->findOrFail($assignment->getKey());
                $allowed = $photoType === 'before'
                    ? $lockedAssignment->status === 'menunggu' && $order->status === 'dikonfirmasi'
                    : $lockedAssignment->status === 'dikerjakan' && $order->status === 'dikerjakan';

                if (! $allowed) {
                    throw ValidationException::withMessages([
                        'photo' => $photoType === 'before'
                            ? 'Foto sebelum hanya dapat diunggah sebelum pekerjaan dimulai.'
                            : 'Foto sesudah hanya dapat diunggah saat pekerjaan sedang dikerjakan.',
                    ]);
                }

                return $lockedAssignment->photos()->create([
                    'photo_type' => $photoType,
                    'file_path' => $path,
                    'uploaded_at' => now(),
                ]);
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
    }
}
