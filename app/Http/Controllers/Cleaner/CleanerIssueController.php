<?php

namespace App\Http\Controllers\Cleaner;

use App\Http\Controllers\Controller;
use App\Models\CleanerAssignment;
use App\Models\CleanerIssue;
use App\Services\CleanerIssueWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CleanerIssueController extends Controller
{
    public function index(Request $request)
    {
        $issues = CleanerIssue::query()
            ->forCleaner($request->user('cleaner')->cleaner)
            ->with('assignment.order.service')
            ->latest()
            ->paginate(12);

        return view('cleaner.issues.index', compact('issues'));
    }

    public function store(Request $request, int $assignment, CleanerIssueWorkflow $workflow)
    {
        $validated = $request->validate([
            'issue_type' => ['required', 'in:'.implode(',', CleanerIssue::TYPES)],
            'description' => ['required', 'string', 'max:3000'],
            'evidence' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $cleaner = $request->user('cleaner')->cleaner;
        $ownedAssignment = CleanerAssignment::query()
            ->forCleaner($cleaner)
            ->findOrFail($assignment);

        $workflow->create($ownedAssignment, $cleaner, $validated, $request->file('evidence'));

        return redirect()
            ->route('cleaner.issues.index')
            ->with('success', 'Laporan kendala berhasil dikirim kepada Admin.');
    }

    public function evidence(Request $request, int $issue)
    {
        $issue = CleanerIssue::query()
            ->forCleaner($request->user('cleaner')->cleaner)
            ->findOrFail($issue);
        abort_unless($issue->evidence_path && Storage::disk('local')->exists($issue->evidence_path), 404);

        return Storage::disk('local')->response($issue->evidence_path);
    }
}
