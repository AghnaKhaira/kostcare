<?php

namespace App\Http\Controllers\Cleaner;

use App\Http\Controllers\Controller;
use App\Models\CleanerHonorarium;
use Illuminate\Http\Request;

class CleanerHonorariumController extends Controller
{
    public function index(Request $request)
    {
        $honorariums = CleanerHonorarium::query()
            ->where('cleaner_id', $request->user('cleaner')->cleaner->id)
            ->with(['order.service', 'walletTransaction'])
            ->orderByDesc('created_at')
            ->paginate(12);

        return view('cleaner.honorariums', compact('honorariums'));
    }
}
