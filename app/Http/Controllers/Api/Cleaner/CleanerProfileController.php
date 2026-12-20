<?php

namespace App\Http\Controllers\Api\Cleaner;

use App\Http\Controllers\Controller;
use App\Http\Resources\CleanerProfileResource;
use Illuminate\Http\Request;

class CleanerProfileController extends Controller
{
    public function show(Request $request)
    {
        return new CleanerProfileResource($request->user()->load('cleaner'));
    }
}
