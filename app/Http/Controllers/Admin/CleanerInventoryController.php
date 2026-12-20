<?php

namespace App\Http\Controllers\Admin;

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
        $services = Service::query()->with(['materials', 'equipments'])->orderBy('name')->get();
        $materials = Material::query()->orderBy('name')->get();
        $equipments = Equipment::query()->orderBy('name')->get();
        $reportedUsages = AssignmentMaterialUsage::query()
            ->with(['assignment.order.service', 'assignment.cleaner', 'material', 'equipment'])
            ->whereIn('status', ['missing', 'damaged', 'needs_extra'])
            ->latest('updated_at')
            ->paginate(15);

        return view('admin.cleaner-inventory.index', compact('services', 'materials', 'equipments', 'reportedUsages'));
    }

    public function storeMaterial(Request $request)
    {
        Material::create($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'unit' => ['required', 'string', 'max:40'],
        ]));

        return back()->with('success', 'Bahan berhasil ditambahkan.');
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

        return back()->with('success', 'Data bahan berhasil diperbarui.');
    }

    public function storeEquipment(Request $request)
    {
        Equipment::create($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]));

        return back()->with('success', 'Peralatan berhasil ditambahkan.');
    }

    public function updateEquipment(Request $request, int $equipment)
    {
        $equipment = Equipment::findOrFail($equipment);
        $equipment->update($request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
        ]));

        return back()->with('success', 'Data peralatan berhasil diperbarui.');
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

        return back()->with('success', 'Bahan berhasil dihubungkan ke layanan.');
    }

    public function detachMaterial(int $service, int $material)
    {
        DB::table('service_materials')
            ->where('service_id', $service)
            ->where('material_id', $material)
            ->delete();

        return back()->with('success', 'Bahan dilepas dari layanan. Checklist penugasan yang sudah dibuat tetap tersimpan.');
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

        return back()->with('success', 'Peralatan berhasil dihubungkan ke layanan.');
    }

    public function detachEquipment(int $service, int $equipment)
    {
        DB::table('service_equipments')
            ->where('service_id', $service)
            ->where('equipment_id', $equipment)
            ->delete();

        return back()->with('success', 'Peralatan dilepas dari layanan. Checklist penugasan yang sudah dibuat tetap tersimpan.');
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
                'reviewed_by' => $request->user('admin')->getKey(),
                'reviewed_at' => now(),
            ]);
            AssignmentMaterialUsageUpdate::create([
                'usage_id' => $item->getKey(),
                'admin_id' => $request->user('admin')->getKey(),
                'status' => $validated['status'],
                'quantity_prepared' => $item->quantity_prepared,
                'note' => $validated['admin_response'],
                'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Tindak lanjut bahan/peralatan berhasil dicatat.');
    }
}
