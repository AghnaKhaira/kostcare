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

            if ($order->status === 'dibatalkan') {
                throw ValidationException::withMessages([
                    'status' => 'Tugas untuk pesanan yang dibatalkan tidak dapat diperbarui.',
                ]);
            }

            $currentAssignment->update(['status' => $nextStatus]);
            $currentAssignment->statusHistory()->create([
                'status' => $nextStatus,
                'changed_at' => now(),
                'notes' => $notes,
            ]);

            if ($nextStatus === 'selesai') {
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
                return $assignment->photos()->create([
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
