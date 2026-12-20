<?php

namespace App\Http\Controllers\Cleaner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cleaner\UploadTaskPhotoRequest;
use App\Models\CleanerAssignment;
use App\Services\CleanerTaskWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CleanerPhotoController extends Controller
{
    public function store(
        UploadTaskPhotoRequest $request,
        int $assignment,
        CleanerTaskWorkflow $workflow
    ) {
        $assignment = CleanerAssignment::query()
            ->forCleaner($request->user('cleaner')->cleaner)
            ->findOrFail($assignment);

        $workflow->uploadPhoto(
            $assignment,
            $request->validated('photo_type'),
            $request->file('photo')
        );

        return redirect()
            ->route('cleaner.tasks.show', $assignment)
            ->with('success', 'Dokumentasi foto berhasil diunggah.');
    }

    public function show(Request $request, int $assignment, int $photo)
    {
        $photo = CleanerAssignment::query()
            ->forCleaner($request->user('cleaner')->cleaner)
            ->findOrFail($assignment)
            ->photos()
            ->findOrFail($photo);

        abort_unless(Storage::disk('local')->exists($photo->file_path), 404);

        $response = Storage::disk('local')->response($photo->file_path);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
