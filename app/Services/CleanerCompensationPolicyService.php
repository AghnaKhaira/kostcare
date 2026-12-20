<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\CleanerCompensationSetting;
use App\Models\CleanerCompensationSettingHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CleanerCompensationPolicyService
{
    public function update(Admin $admin, array $data): CleanerCompensationSetting
    {
        if ($data['cleaner_percentage'] + $data['company_percentage'] !== 100) {
            throw ValidationException::withMessages([
                'company_percentage' => 'Persentase Cleaner dan perusahaan harus berjumlah 100%.',
            ]);
        }

        return DB::transaction(function () use ($admin, $data) {
            $settings = CleanerCompensationSetting::query()
                ->whereKey(1)
                ->lockForUpdate()
                ->firstOrFail();
            $sharesChanged = $settings->cleaner_percentage !== $data['cleaner_percentage']
                || $settings->company_percentage !== $data['company_percentage'];
            if ($sharesChanged && $settings->agreement_version === $data['agreement_version']) {
                throw ValidationException::withMessages([
                    'agreement_version' => 'Perubahan pembagian honor harus menggunakan versi perjanjian yang baru.',
                ]);
            }

            $settings->update([...$data, 'updated_by' => $admin->getKey()]);
            CleanerCompensationSettingHistory::create([
                ...$data,
                'changed_by' => $admin->getKey(),
                'created_at' => now(),
            ]);

            return $settings->fresh();
        });
    }
}
