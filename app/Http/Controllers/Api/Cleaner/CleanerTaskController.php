<?php

namespace App\Http\Controllers\Api\Cleaner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cleaner\UpdateTaskStatusRequest;
use App\Http\Requests\Cleaner\UploadTaskPhotoRequest;
use App\Http\Resources\CleanerHonorariumResource;
use App\Http\Resources\CleanerTaskResource;
use App\Http\Resources\TaskPhotoResource;
use App\Http\Resources\TaskStatusHistoryResource;
use App\Models\CleanerAssignment;
use App\Models\CleanerHonorarium;
use App\Services\AssignmentChecklistWorkflow;
use App\Services\CleanerTaskWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CleanerTaskController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'status' => ['nullable', 'in:menunggu,dikerjakan,selesai,dibatalkan'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $assignments = CleanerAssignment::query()
            ->forCleaner($request->user()->cleaner)
            ->with(['order.service', 'photos'])
            ->when($validated['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderByDesc('assigned_at')
            ->paginate($validated['per_page'] ?? 15);

        return CleanerTaskResource::collection($assignments);
    }

    public function show(Request $request, int $assignment, AssignmentChecklistWorkflow $checklistWorkflow)
    {
        $assignment = CleanerAssignment::query()
            ->forCleaner($request->user()->cleaner)
            ->with(['order.service', 'photos', 'statusHistory'])
            ->findOrFail($assignment);
        $checklistWorkflow->snapshot($assignment);
        $assignment->load('materialUsages.material', 'materialUsages.equipment');

        return new CleanerTaskResource($assignment);
    }

    public function updateStatus(
        UpdateTaskStatusRequest $request,
        int $assignment,
        CleanerTaskWorkflow $workflow
    ) {
        $assignment = CleanerAssignment::query()
            ->forCleaner($request->user()->cleaner)
            ->with('order')
            ->findOrFail($assignment);

        $updatedAssignment = $workflow->transition(
            $assignment,
            $request->validated('status'),
            $request->validated('notes')
        );

        return new CleanerTaskResource($updatedAssignment);
    }

    public function storePhoto(
        UploadTaskPhotoRequest $request,
        int $assignment,
        CleanerTaskWorkflow $workflow
    ) {
        $assignment = CleanerAssignment::query()
            ->forCleaner($request->user()->cleaner)
            ->findOrFail($assignment);

        $photo = $workflow->uploadPhoto(
            $assignment,
            $request->validated('photo_type'),
            $request->file('photo')
        );

        return (new TaskPhotoResource($photo))->response()->setStatusCode(201);
    }

    public function showPhoto(Request $request, int $assignment, int $photo)
    {
        $photo = CleanerAssignment::query()
            ->forCleaner($request->user()->cleaner)
            ->findOrFail($assignment)
            ->photos()
            ->findOrFail($photo);

        abort_unless(Storage::disk('local')->exists($photo->file_path), 404);

        $response = Storage::disk('local')->response($photo->file_path);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public function history(Request $request, int $assignment)
    {
        $history = CleanerAssignment::query()
            ->forCleaner($request->user()->cleaner)
            ->findOrFail($assignment)
            ->statusHistory()
            ->orderByDesc('changed_at')
            ->get();

        return TaskStatusHistoryResource::collection($history);
    }

    public function historyIndex(Request $request)
    {
        $assignments = CleanerAssignment::query()
            ->forCleaner($request->user()->cleaner)
            ->whereIn('status', ['selesai', 'dibatalkan'])
            ->with(['order.service', 'photos'])
            ->orderByDesc('assigned_at')
            ->paginate(15);

        return CleanerTaskResource::collection($assignments);
    }

    public function honorariums(Request $request)
    {
        $honorariums = CleanerHonorarium::query()
            ->where('cleaner_id', $request->user()->cleaner->id)
            ->with('order.service')
            ->orderByDesc('created_at')
            ->paginate(15);

        return CleanerHonorariumResource::collection($honorariums);
    }
}
