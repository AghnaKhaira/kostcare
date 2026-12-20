<?php

namespace App\Http\Controllers\Api\Cleaner;

use App\Http\Controllers\Controller;
use App\Models\CleanerAssignment;
use App\Services\AssignmentChecklistWorkflow;
use Illuminate\Http\Request;

class CleanerInventoryController extends Controller
{
    public function index(Request $request, int $assignment, AssignmentChecklistWorkflow $workflow)
    {
        $ownedAssignment = CleanerAssignment::query()
            ->forCleaner($request->user()->cleaner)
            ->whereIn('status', ['menunggu', 'dikerjakan'])
            ->with(['order.service.materials', 'order.service.equipments'])
            ->findOrFail($assignment);
        $workflow->snapshot($ownedAssignment);

        return response()->json([
            'data' => $ownedAssignment->materialUsages()
                ->with(['material:id,name,unit', 'equipment:id,name'])
                ->orderBy('id')
                ->get()
                ->map(fn ($usage) => [
                    'id' => $usage->id,
                    'type' => $usage->material_id ? 'material' : 'equipment',
                    'name' => $usage->item_name_snapshot,
                    'unit' => $usage->item_unit_snapshot,
                    'quantity_required' => $usage->quantity_required,
                    'quantity_prepared' => $usage->quantity_prepared,
                    'status' => $usage->status,
                    'notes' => $usage->notes,
                    'checked_at' => $usage->checked_at,
                ]),
        ]);
    }

    public function update(
        Request $request,
        int $assignment,
        int $usage,
        AssignmentChecklistWorkflow $workflow
    ) {
        $ownedAssignment = CleanerAssignment::query()
            ->forCleaner($request->user()->cleaner)
            ->whereIn('status', ['menunggu', 'dikerjakan'])
            ->findOrFail($assignment);
        $usage = $ownedAssignment->materialUsages()->findOrFail($usage);
        $validated = $request->validate([
            'status' => ['required', 'in:pending,prepared,missing,damaged,needs_extra'],
            'quantity_prepared' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'required_if:status,missing,damaged,needs_extra', 'string', 'max:1000'],
        ]);
        $usage = $workflow->update($ownedAssignment, $usage, $validated, $request->user()->cleaner);

        return response()->json(['data' => [
            'id' => $usage->id,
            'status' => $usage->status,
            'quantity_required' => $usage->quantity_required,
            'quantity_prepared' => $usage->quantity_prepared,
            'notes' => $usage->notes,
            'checked_at' => $usage->checked_at,
        ]]);
    }
}
