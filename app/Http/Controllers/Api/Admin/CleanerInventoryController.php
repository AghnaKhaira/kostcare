<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AssignmentMaterialUsage;
use App\Models\AssignmentMaterialUsageUpdate;
use App\Models\Equipment;
use App\Models\Material;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CleanerInventoryController extends Controller
{
    public function index()
    {
        return response()->json(['data' => [
            'services' => Service::query()->with(['materials', 'equipments'])->orderBy('name')->get(),
            'materials' => Material::query()->orderBy('name')->get(),
            'equipments' => Equipment::query()->orderBy('name')->get(),
            'reported_usages' => AssignmentMaterialUsage::query()
                ->with(['assignment.order.service', 'assignment.cleaner', 'material', 'equipment'])
                ->whereIn('status', ['missing', 'damaged', 'needs_extra'])
                ->latest('updated_at')
                ->paginate(20),
        ]]);
    }

    public function storeMaterial(Request $request)
    {
        $material = Material::create($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'unit' => ['required', 'string', 'max:40'],
        ]));

        return response()->json(['data' => $material], 201);
    }

    public function updateMaterial(Request $request, int $material)
    {
        $material = Material::findOrFail($material);
        $material->update($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'unit' => ['required', 'string', 'max:40'],
            'is_active' => ['required', 'boolean'],
        ]));

        return response()->json(['data' => $material->fresh()]);
    }

    public function storeEquipment(Request $request)
    {
        $equipment = Equipment::create($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]));

        return response()->json(['data' => $equipment], 201);
    }

    public function updateEquipment(Request $request, int $equipment)
    {
        $equipment = Equipment::findOrFail($equipment);
        $equipment->update($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
        ]));

        return response()->json(['data' => $equipment->fresh()]);
    }

    public function attachMaterial(Request $request)
    {
        $validated = $request->validate([
            'service_id' => ['required', 'exists:services,id'],
            'material_id' => ['required', 'exists:materials,id'],
            'quantity_required' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);
        abort_unless(Material::whereKey($validated['material_id'])->where('is_active', true)->exists(), 404);
        DB::table('service_materials')->updateOrInsert(
            ['service_id' => $validated['service_id'], 'material_id' => $validated['material_id']],
            ['quantity_required' => $validated['quantity_required'], 'updated_at' => now(), 'created_at' => now()]
        );

        return response()->json(['data' => $validated], 201);
    }

    public function detachMaterial(int $service, int $material)
    {
        DB::table('service_materials')->where('service_id', $service)->where('material_id', $material)->delete();

        return response()->noContent();
    }

    public function attachEquipment(Request $request)
    {
        $validated = $request->validate([
            'service_id' => ['required', 'exists:services,id'],
            'equipment_id' => ['required', 'exists:equipments,id'],
            'quantity_required' => ['required', 'integer', 'min:1', 'max:1000'],
        ]);
        abort_unless(Equipment::whereKey($validated['equipment_id'])->where('is_active', true)->exists(), 404);
        DB::table('service_equipments')->updateOrInsert(
            ['service_id' => $validated['service_id'], 'equipment_id' => $validated['equipment_id']],
            ['quantity_required' => $validated['quantity_required'], 'updated_at' => now(), 'created_at' => now()]
        );

        return response()->json(['data' => $validated], 201);
    }

    public function detachEquipment(int $service, int $equipment)
    {
        DB::table('service_equipments')->where('service_id', $service)->where('equipment_id', $equipment)->delete();

        return response()->noContent();
    }

    public function reviewUsage(Request $request, int $usage)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected'],
            'admin_response' => ['required', 'string', 'max:1000'],
        ]);
        DB::transaction(function () use ($validated, $request, $usage) {
            $item = AssignmentMaterialUsage::query()->lockForUpdate()->findOrFail($usage);
            if (! in_array($item->status, ['missing', 'damaged', 'needs_extra'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya laporan kekurangan atau kerusakan yang dapat ditindaklanjuti.',
                ]);
            }
            $item->update([
                'status' => $validated['status'],
                'admin_response' => $validated['admin_response'],
                'reviewed_by' => $request->user()->getKey(),
                'reviewed_at' => now(),
            ]);
            AssignmentMaterialUsageUpdate::create([
                'usage_id' => $item->getKey(),
                'admin_id' => $request->user()->getKey(),
                'status' => $validated['status'],
                'quantity_prepared' => $item->quantity_prepared,
                'note' => $validated['admin_response'],
                'created_at' => now(),
            ]);
        });

        return response()->json(['data' => ['id' => $usage, 'status' => $validated['status']]]);
    }
}
