<?php

namespace App\Http\Controllers\Cleaner;

use App\Http\Controllers\Controller;
use App\Models\CleanerAssignment;
use App\Services\AssignmentChecklistWorkflow;
use Illuminate\Http\Request;

class CleanerInventoryController extends Controller
{
    public function index(Request $request, AssignmentChecklistWorkflow $workflow)
    {
        $assignments = CleanerAssignment::query()
            ->forCleaner($request->user('cleaner')->cleaner)
            ->with(['order.service.materials', 'order.service.equipments'])
            ->whereIn('status', ['menunggu', 'dikerjakan'])
            ->orderByDesc('assigned_at')
            ->get();

        foreach ($assignments as $assignment) {
            $workflow->snapshot($assignment);
            $assignment->load('materialUsages.material', 'materialUsages.equipment');
        }

        return view('cleaner.inventory.index', compact('assignments'));
    }

    public function update(
        Request $request,
        int $assignment,
        int $usage,
        AssignmentChecklistWorkflow $workflow
    ) {
        $cleaner = $request->user('cleaner')->cleaner;
        $assignment = CleanerAssignment::query()
            ->forCleaner($cleaner)
            ->whereIn('status', ['menunggu', 'dikerjakan'])
            ->findOrFail($assignment);
        $usage = $assignment->materialUsages()->findOrFail($usage);
        $validated = $request->validate([
            'status' => ['required', 'in:pending,prepared,missing,damaged,needs_extra'],
            'quantity_prepared' => ['required', 'integer', 'min:0'],
            'notes' => ['nullable', 'required_if:status,missing,damaged,needs_extra', 'string', 'max:1000'],
        ]);
        $workflow->update($assignment, $usage, $validated, $cleaner);

        return back()->with('success', 'Checklist berhasil diperbarui.');
    }
}
