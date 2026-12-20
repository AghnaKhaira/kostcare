<?php

namespace App\Http\Controllers\Cleaner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cleaner\UpdateTaskStatusRequest;
use App\Models\CleanerAssignment;
use App\Services\AssignmentChecklistWorkflow;
use App\Services\CleanerTaskWorkflow;
use Illuminate\Http\Request;

class CleanerTaskController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'status' => ['nullable', 'in:menunggu,dikerjakan,selesai,dibatalkan'],
        ]);

        $assignments = CleanerAssignment::query()
            ->forCleaner($request->user('cleaner')->cleaner)
            ->with('order.service')
            ->when($validated['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc('assigned_at')
            ->paginate(12)
            ->withQueryString();

        return view('cleaner.tasks.index', compact('assignments'));
    }

    public function show(Request $request, int $assignment, AssignmentChecklistWorkflow $checklistWorkflow)
    {
        $assignment = CleanerAssignment::query()
            ->forCleaner($request->user('cleaner')->cleaner)
            ->with(['order.service', 'photos', 'statusHistory'])
            ->findOrFail($assignment);
        $checklistWorkflow->snapshot($assignment);
        $assignment->load('materialUsages.material', 'materialUsages.equipment');

        return view('cleaner.tasks.show', compact('assignment'));
    }

    public function updateStatus(
        UpdateTaskStatusRequest $request,
        int $assignment,
        CleanerTaskWorkflow $workflow
    ) {
        $assignment = CleanerAssignment::query()
            ->forCleaner($request->user('cleaner')->cleaner)
            ->with('order')
            ->findOrFail($assignment);

        $workflow->transition($assignment, $request->validated('status'), $request->validated('notes'));

        return redirect()
            ->route('cleaner.tasks.show', $assignment)
            ->with('success', 'Status tugas berhasil diperbarui.');
    }
}
