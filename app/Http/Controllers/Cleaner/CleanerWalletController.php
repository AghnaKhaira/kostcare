<?php

namespace App\Http\Controllers\Cleaner;

use App\Http\Controllers\Controller;
use App\Models\Cleaner;
use App\Services\CleanerWalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CleanerWalletController extends Controller
{
    public function index(Request $request, CleanerWalletService $walletService)
    {
        $cleaner = $request->user('cleaner')->cleaner;
        $summary = $walletService->summary($cleaner);
        $accounts = $cleaner->payoutAccounts()->orderByDesc('is_primary')->latest()->get();
        $transactions = $summary['wallet']->transactions()
            ->with(['honorarium.order', 'withdrawalRequest'])
            ->latest()
            ->paginate(12);
        $withdrawals = $cleaner->withdrawalRequests()->with('payoutAccount')->latest()->limit(8)->get();

        return view('cleaner.wallet.index', compact('summary', 'accounts', 'transactions', 'withdrawals'));
    }

    public function storePayoutAccount(Request $request)
    {
        $validated = $request->validate([
            'account_type' => ['required', 'in:bank,ewallet'],
            'provider_name' => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'string', 'regex:/^[0-9]{6,34}$/'],
            'account_holder_name' => ['required', 'string', 'max:255'],
            'is_primary' => ['nullable', 'boolean'],
        ]);
        $cleaner = $request->user('cleaner')->cleaner;

        DB::transaction(function () use ($validated, $cleaner) {
            Cleaner::query()->lockForUpdate()->findOrFail($cleaner->getKey());
            $makePrimary = ($validated['is_primary'] ?? false)
                || ! $cleaner->payoutAccounts()->where('is_primary', true)->exists();
            if ($makePrimary) {
                $cleaner->payoutAccounts()->update(['is_primary' => false]);
            }
            $cleaner->payoutAccounts()->create([
                ...$validated,
                'is_primary' => $makePrimary,
            ]);
        });

        return back()->with('success', 'Rekening pencairan berhasil disimpan.');
    }

    public function makePrimary(Request $request, int $account)
    {
        $cleaner = $request->user('cleaner')->cleaner;
        $payoutAccount = $cleaner->payoutAccounts()->findOrFail($account);

        DB::transaction(function () use ($cleaner, $payoutAccount) {
            Cleaner::query()->lockForUpdate()->findOrFail($cleaner->getKey());
            $cleaner->payoutAccounts()->lockForUpdate()->update(['is_primary' => false]);
            $payoutAccount->update(['is_primary' => true]);
        });

        return back()->with('success', 'Rekening utama berhasil diperbarui.');
    }

    public function requestWithdrawal(Request $request, CleanerWalletService $walletService)
    {
        $validated = $request->validate([
            'payout_account_id' => ['required', 'integer'],
            'amount' => ['required', 'integer', 'min:1'],
        ]);
        $cleaner = $request->user('cleaner')->cleaner;
        $payoutAccount = $cleaner->payoutAccounts()->findOrFail($validated['payout_account_id']);
        $walletService->requestWithdrawal($cleaner, $payoutAccount, (int) $validated['amount']);

        return back()->with('success', 'Pengajuan pencairan dikirim dan saldonya dicadangkan untuk mencegah pengajuan ganda.');
    }
}
