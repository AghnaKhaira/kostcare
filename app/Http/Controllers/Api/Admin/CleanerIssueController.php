<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\CleanerIssueResource;
use App\Models\CleanerIssue;
use App\Services\CleanerIssueWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CleanerIssueController extends Controller
{
    public function index()
    {
        return CleanerIssueResource::collection(
            CleanerIssue::query()
                ->with(['cleaner', 'assignment.order.service', 'updates'])
                ->latest()
                ->paginate(20)
        );
    }

    public function update(Request $request, int $issue, CleanerIssueWorkflow $workflow)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', CleanerIssue::STATUSES)],
            'admin_response' => ['required', 'string', 'max:3000'],
            'resolution_action' => ['nullable', 'in:none,cancel_assignment,cancel_order'],
            'replacement_cleaner_id' => ['nullable', 'integer', 'exists:cleaners,id'],
            'booking_date' => ['nullable', 'date', 'after_or_equal:today', 'required_with:booking_time'],
            'booking_time' => ['nullable', 'date_format:H:i', 'required_with:booking_date'],
        ]);
        $updated = $workflow->review(
            CleanerIssue::findOrFail($issue),
            $request->user(),
            $validated['status'],
            $validated['admin_response'],
            $validated
        );

        return new CleanerIssueResource($updated);
    }

    public function evidence(int $issue)
    {
        $issue = CleanerIssue::findOrFail($issue);
        abort_unless($issue->evidence_path && Storage::disk('local')->exists($issue->evidence_path), 404);

        return Storage::disk('local')->response($issue->evidence_path);
    }
}
