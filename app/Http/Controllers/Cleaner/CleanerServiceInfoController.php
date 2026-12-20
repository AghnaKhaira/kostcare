<?php

namespace App\Http\Controllers\Cleaner;

use App\Http\Controllers\Controller;
use App\Models\CleanerCompensationSetting;
use App\Models\Service;

class CleanerServiceInfoController extends Controller
{
    public function index()
    {
        $settings = CleanerCompensationSetting::current();
        $services = Service::query()
            ->where('is_active', true)
            ->with(['materials' => fn ($query) => $query->where('materials.is_active', true), 'equipments' => fn ($query) => $query->where('equipments.is_active', true)])
            ->orderBy('name')
            ->get();
        $services->each(fn (Service $service) => $service->setAttribute('cleaner_percentage', $settings->cleaner_percentage));

        return view('cleaner.services.index', compact('services', 'settings'));
    }
}
