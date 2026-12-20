<?php

namespace App\Http\Controllers\Api\Cleaner;

use App\Http\Controllers\Controller;
use App\Http\Resources\CleanerIssueResource;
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
            ->forCleaner($request->user()->cleaner)
            ->with(['assignment.order', 'updates'])
            ->latest()
            ->paginate($request->validate(['per_page' => ['nullable', 'integer', 'min:1', 'max:50']])['per_page'] ?? 15);

        return CleanerIssueResource::collection($issues);
    }

    public function show(Request $request, int $issue)
    {
        $issue = CleanerIssue::query()
            ->forCleaner($request->user()->cleaner)
            ->with(['assignment.order', 'updates'])
            ->findOrFail($issue);

        return new CleanerIssueResource($issue);
    }

    public function store(Request $request, int $assignment, CleanerIssueWorkflow $workflow)
    {
        $validated = $request->validate([
            'issue_type' => ['required', 'in:'.implode(',', CleanerIssue::TYPES)],
            'description' => ['required', 'string', 'max:3000'],
            'evidence' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $cleaner = $request->user()->cleaner;
        $ownedAssignment = CleanerAssignment::query()
            ->forCleaner($cleaner)
            ->findOrFail($assignment);
        $issue = $workflow->create($ownedAssignment, $cleaner, $validated, $request->file('evidence'));

        return (new CleanerIssueResource($issue))->response()->setStatusCode(201);
    }

    public function evidence(Request $request, int $issue)
    {
        $issue = CleanerIssue::query()
            ->forCleaner($request->user()->cleaner)
            ->findOrFail($issue);
        abort_unless($issue->evidence_path && Storage::disk('local')->exists($issue->evidence_path), 404);

        return Storage::disk('local')->response($issue->evidence_path);
    }
}
