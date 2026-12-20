<?php

namespace App\Http\Controllers\Cleaner;

use App\Http\Controllers\Controller;
use App\Models\CleanerAssignment;
use Illuminate\Http\Request;

class CleanerHistoryController extends Controller
{
    public function index(Request $request)
    {
        $assignments = CleanerAssignment::query()
            ->forCleaner($request->user('cleaner')->cleaner)
            ->whereIn('status', ['selesai', 'dibatalkan'])
            ->with(['order.service', 'photos'])
            ->orderByDesc('assigned_at')
            ->paginate(12);

        return view('cleaner.history', compact('assignments'));
    }
}
