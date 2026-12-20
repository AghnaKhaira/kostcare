<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cleaner;
use App\Models\CleanerCompensationSetting;
use App\Models\CleanerHonorarium;
use App\Services\CleanerCompensationPolicyService;
use App\Services\CleanerWalletService;
use Illuminate\Http\Request;

class HonorController extends Controller
{
    public function index()
    {
        return $this->renderPage();
    }

    public function show(int $cleanerId)
    {
        $cleaner = Cleaner::query()->findOrFail($cleanerId);

        return $this->renderPage($cleaner);
    }

    private function renderPage(?Cleaner $selectedCleaner = null)
    {
        $settings = CleanerCompensationSetting::current();
        $cleaners = Cleaner::query()
            ->whereHas('honorariums')
            ->withSum('honorariums as total_honorarium', 'cleaner_amount')
            ->orderBy('name')
            ->paginate(15, ['*'], 'cleaner_page');
        $honorariums = $selectedCleaner
            ? $selectedCleaner->honorariums()->with(['cleaner', 'order.service', 'assignment'])->latest()->paginate(20, ['*'], 'honor_page')
            : CleanerHonorarium::query()->with(['cleaner', 'order.service'])->latest()->paginate(20);

        return view('admin.honorariums.index', compact('settings', 'cleaners', 'honorariums', 'selectedCleaner'));
    }

    public function updatePercentage(Request $request, CleanerCompensationPolicyService $policyService)
    {
        $validated = $request->validate([
            'cleaner_percentage' => ['required', 'integer', 'between:1,99'],
            'company_percentage' => ['required', 'integer', 'between:1,99'],
            'agreement_version' => ['required', 'string', 'regex:/^\\d+(\\.\\d+){0,2}$/', 'max:40'],
        ]);
        $policyService->update($request->user('admin'), [
            ...$validated,
            'payment_cycle' => 'weekly',
            'payment_day_of_week' => CleanerCompensationSetting::current()->payment_day_of_week,
        ]);

        return back()->with('success', 'Persentase honor berhasil diperbarui. Snapshot order lama tetap berlaku.');
    }

    public function markAsPaid(int $honorId, Request $request, CleanerWalletService $walletService)
    {
        $walletService->verifyHonorarium(
            CleanerHonorarium::findOrFail($honorId),
            $request->user('admin')
        );

        return back()->with('success', 'Honor diverifikasi dan saldo Cleaner diperbarui.');
    }
}
