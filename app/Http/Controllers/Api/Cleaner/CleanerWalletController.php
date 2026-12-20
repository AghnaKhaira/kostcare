<?php

namespace App\Http\Controllers\Api\Cleaner;

use App\Http\Controllers\Controller;
use App\Models\Cleaner;
use App\Services\CleanerWalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CleanerWalletController extends Controller
{
    public function show(Request $request, CleanerWalletService $walletService)
    {
        $cleaner = $request->user()->cleaner;
        $summary = $walletService->summary($cleaner);

        return response()->json(['data' => [
            'available_balance' => $summary['available_balance'],
            'pending_balance' => $summary['pending_balance'],
            'earned_total' => $summary['earned_total'],
            'withdrawn_total' => $summary['withdrawn_total'],
            'payout_accounts' => $cleaner->payoutAccounts()->latest()->get()->map(fn ($account) => [
                'id' => $account->id,
                'account_type' => $account->account_type,
                'provider_name' => $account->provider_name,
                'masked_account_number' => $account->masked_account_number,
                'account_holder_name' => $account->account_holder_name,
                'is_primary' => $account->is_primary,
            ]),
            'transactions' => $summary['wallet']->transactions()->latest()->limit(30)->get()->map(fn ($transaction) => [
                'id' => $transaction->id,
                'transaction_type' => $transaction->transaction_type,
                'amount' => $transaction->amount,
                'description' => $transaction->description,
                'status' => $transaction->status,
                'created_at' => $transaction->created_at,
            ]),
        ]]);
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
        $cleaner = $request->user()->cleaner;

        $account = DB::transaction(function () use ($validated, $cleaner) {
            Cleaner::query()->lockForUpdate()->findOrFail($cleaner->getKey());
            $makePrimary = ($validated['is_primary'] ?? false)
                || ! $cleaner->payoutAccounts()->where('is_primary', true)->exists();
            if ($makePrimary) {
                $cleaner->payoutAccounts()->update(['is_primary' => false]);
            }

            return $cleaner->payoutAccounts()->create([
                ...$validated,
                'is_primary' => $makePrimary,
            ]);
        });

        return response()->json(['data' => [
            'id' => $account->id,
            'account_type' => $account->account_type,
            'provider_name' => $account->provider_name,
            'masked_account_number' => $account->masked_account_number,
            'account_holder_name' => $account->account_holder_name,
            'is_primary' => $account->is_primary,
        ]], 201);
    }

    public function makePrimary(Request $request, int $account)
    {
        $cleaner = $request->user()->cleaner;
        $payoutAccount = $cleaner->payoutAccounts()->findOrFail($account);
        DB::transaction(function () use ($cleaner, $payoutAccount) {
            Cleaner::query()->lockForUpdate()->findOrFail($cleaner->getKey());
            $cleaner->payoutAccounts()->lockForUpdate()->update(['is_primary' => false]);
            $payoutAccount->update(['is_primary' => true]);
        });

        return response()->json(['data' => ['id' => $payoutAccount->id, 'is_primary' => true]]);
    }

    public function requestWithdrawal(Request $request, CleanerWalletService $walletService)
    {
        $validated = $request->validate([
            'payout_account_id' => ['required', 'integer'],
            'amount' => ['required', 'integer', 'min:1'],
        ]);
        $cleaner = $request->user()->cleaner;
        $payoutAccount = $cleaner->payoutAccounts()->findOrFail($validated['payout_account_id']);
        $withdrawal = $walletService->requestWithdrawal($cleaner, $payoutAccount, (int) $validated['amount']);

        return response()->json(['data' => [
            'id' => $withdrawal->id,
            'amount' => $withdrawal->amount,
            'status' => $withdrawal->status,
            'created_at' => $withdrawal->created_at,
        ]], 201);
    }
}
