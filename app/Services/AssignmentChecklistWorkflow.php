<?php

namespace App\Services;

use App\Models\AssignmentMaterialUsage;
use App\Models\AssignmentMaterialUsageUpdate;
use App\Models\Cleaner;
use App\Models\CleanerAssignment;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignmentChecklistWorkflow
{
    public function snapshot(CleanerAssignment $assignment): void
    {
        $assignment->loadMissing('order.service.materials', 'order.service.equipments');
        $service = $assignment->order?->service;

        if (! $service) {
            return;
        }

        DB::transaction(function () use ($assignment, $service) {
            foreach ($service->materials as $material) {
                AssignmentMaterialUsage::firstOrCreate(
                    ['assignment_id' => $assignment->getKey(), 'material_id' => $material->getKey()],
                    [
                        'item_name_snapshot' => $material->name,
                        'item_unit_snapshot' => $material->unit,
                        'quantity_required' => $material->pivot->quantity_required,
                    ]
                );
            }

            foreach ($service->equipments as $equipment) {
                AssignmentMaterialUsage::firstOrCreate(
                    ['assignment_id' => $assignment->getKey(), 'equipment_id' => $equipment->getKey()],
                    [
                        'item_name_snapshot' => $equipment->name,
                        'quantity_required' => $equipment->pivot->quantity_required,
                    ]
                );
            }
        });
    }

    public function update(
        CleanerAssignment $assignment,
        AssignmentMaterialUsage $usage,
        array $data,
        Cleaner $cleaner
    ): AssignmentMaterialUsage {
        if ((int) $usage->assignment_id !== (int) $assignment->getKey()
            || (int) $assignment->cleaner_id !== (int) $cleaner->getKey()) {
            abort(404);
        }

        if ($data['status'] === 'prepared' && $data['quantity_prepared'] < $usage->quantity_required) {
            throw ValidationException::withMessages([
                'quantity_prepared' => 'Jumlah yang disiapkan tidak boleh kurang dari kebutuhan.',
            ]);
        }

        return DB::transaction(function () use ($usage, $data, $cleaner) {
            $lockedUsage = AssignmentMaterialUsage::query()->lockForUpdate()->findOrFail($usage->getKey());
            $lockedUsage->update([
                'status' => $data['status'],
                'quantity_prepared' => $data['quantity_prepared'],
                'notes' => $data['notes'] ?? null,
                'checked_at' => now(),
            ]);
            AssignmentMaterialUsageUpdate::create([
                'usage_id' => $lockedUsage->getKey(),
                'cleaner_id' => $cleaner->getKey(),
                'status' => $data['status'],
                'quantity_prepared' => $data['quantity_prepared'],
                'note' => $data['notes'] ?? null,
                'created_at' => now(),
            ]);

            return $lockedUsage->fresh(['material', 'equipment']);
        });
    }
}
