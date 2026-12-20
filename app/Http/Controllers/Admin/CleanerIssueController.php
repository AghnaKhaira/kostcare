<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cleaner;
use App\Models\CleanerIssue;
use App\Services\CleanerIssueWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CleanerIssueController extends Controller
{
    public function index()
    {
        $issues = CleanerIssue::query()
            ->with(['cleaner', 'assignment.order.service', 'updates'])
            ->latest()
            ->paginate(20);
        $activeCleaners = Cleaner::query()
            ->where('is_active', true)
            ->whereHas('user', fn ($query) => $query->where('role', 'cleaner'))
            ->orderBy('name')
            ->get();

        return view('admin.cleaner-issues.index', compact('issues', 'activeCleaners'));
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
        $issue = CleanerIssue::findOrFail($issue);

        $workflow->review(
            $issue,
            $request->user('admin'),
            $validated['status'],
            $validated['admin_response'],
            $validated
        );

        return back()->with('success', 'Tindak lanjut laporan kendala berhasil dicatat.');
    }

    public function evidence(int $issue)
    {
        $issue = CleanerIssue::findOrFail($issue);
        abort_unless($issue->evidence_path && Storage::disk('local')->exists($issue->evidence_path), 404);

        return Storage::disk('local')->response($issue->evidence_path);
    }
}
