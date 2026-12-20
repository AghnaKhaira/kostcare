<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CleanerCompensationSetting;
use App\Models\CleanerCompensationSettingHistory;
use App\Models\CleanerHonorarium;
use App\Models\WithdrawalRequest;
use App\Services\CleanerCompensationPolicyService;
use App\Services\CleanerWalletService;
use Illuminate\Http\Request;

class CleanerFinanceController extends Controller
{
    public function index()
    {
        $settings = CleanerCompensationSetting::current();
        $pendingHonorariums = CleanerHonorarium::query()
            ->where('payment_status', 'pending')
            ->with(['cleaner', 'order.service'])
            ->orderBy('created_at')
            ->paginate(20, ['*'], 'honor_page');
        $withdrawals = WithdrawalRequest::query()
            ->whereIn('status', ['pending', 'approved', 'processing'])
            ->with(['cleaner', 'payoutAccount'])
            ->orderBy('created_at')
            ->paginate(20, ['*'], 'withdrawal_page');
        $withdrawalHistory = WithdrawalRequest::query()
            ->whereIn('status', ['paid', 'rejected'])
            ->with(['cleaner', 'payoutAccount', 'events'])
            ->latest('processed_at')
            ->paginate(20, ['*'], 'history_page');
        $settingHistory = CleanerCompensationSettingHistory::query()
            ->latest('created_at')
            ->limit(20)
            ->get();

        return view('admin.cleaner-finance.index', compact(
            'settings',
            'pendingHonorariums',
            'withdrawals',
            'withdrawalHistory',
            'settingHistory'
        ));
    }

    public function updateSettings(Request $request, CleanerCompensationPolicyService $policyService)
    {
        $validated = $request->validate([
            'cleaner_percentage' => ['required', 'integer', 'min:1', 'max:99'],
            'company_percentage' => ['required', 'integer', 'min:1', 'max:99'],
            'agreement_version' => ['required', 'string', 'regex:/^\\d+(\\.\\d+){0,2}$/', 'max:40'],
            'payment_cycle' => ['required', 'in:weekly'],
            'payment_day_of_week' => ['required', 'integer', 'between:1,7'],
        ]);
        $policyService->update($request->user('admin'), $validated);

        return back()->with('success', 'Kebijakan honor mingguan berhasil diperbarui. Snapshot order dan perjanjian lama tidak diubah.');
    }

    public function verifyHonor(int $honorarium, Request $request, CleanerWalletService $walletService)
    {
        $walletService->verifyHonorarium(
            CleanerHonorarium::findOrFail($honorarium),
            $request->user('admin')
        );

        return back()->with('success', 'Honor diverifikasi dan dicatat satu kali ke saldo tersedia Cleaner.');
    }

    public function updateWithdrawal(int $withdrawal, Request $request, CleanerWalletService $walletService)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:approved,processing,paid,rejected'],
            'admin_note' => ['nullable', 'string', 'max:1000', 'required_if:status,rejected'],
            'transfer_completed' => ['nullable', 'boolean'],
        ]);

        $walletService->processWithdrawal(
            WithdrawalRequest::findOrFail($withdrawal),
            $request->user('admin'),
            $validated['status'],
            $validated['admin_note'] ?? null,
            $request->boolean('transfer_completed')
        );

        return back()->with('success', 'Status pencairan dan transaksi wallet berhasil dicatat.');
    }
}
