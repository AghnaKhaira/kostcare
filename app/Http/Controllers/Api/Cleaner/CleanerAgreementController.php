<?php

namespace App\Http\Controllers\Api\Cleaner;

use App\Http\Controllers\Controller;
use App\Http\Resources\CleanerAgreementResource;
use Illuminate\Http\Request;

class CleanerAgreementController extends Controller
{
    public function show(Request $request)
    {
        $agreement = $request->user()->cleaner
            ->agreements()
            ->latest('accepted_at')
            ->firstOrFail();

        return new CleanerAgreementResource($agreement);
    }
}
