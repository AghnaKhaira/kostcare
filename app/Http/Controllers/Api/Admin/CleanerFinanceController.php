<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\CleanerHonorariumResource;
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
        return response()->json(['data' => [
            'settings' => CleanerCompensationSetting::current(),
            'settings_history' => CleanerCompensationSettingHistory::query()->latest('created_at')->limit(20)->get(),
            'pending_honorariums' => CleanerHonorariumResource::collection(
                CleanerHonorarium::query()
                    ->where('payment_status', 'pending')
                    ->with(['cleaner', 'order.service'])
                    ->orderBy('created_at')
                    ->paginate(20)
            ),
            'withdrawals' => WithdrawalRequest::query()
                ->whereIn('status', ['pending', 'approved', 'processing'])
                ->with(['cleaner', 'payoutAccount'])
                ->orderBy('created_at')
                ->paginate(20)
                ->through(fn ($withdrawal) => [
                    'id' => $withdrawal->id,
                    'cleaner' => $withdrawal->cleaner?->name,
                    'amount' => $withdrawal->amount,
                    'status' => $withdrawal->status,
                    'account_type' => $withdrawal->payoutAccount?->account_type,
                    'provider_name' => $withdrawal->payoutAccount?->provider_name,
                    'account_number' => $withdrawal->payoutAccount?->account_number,
                    'account_holder_name' => $withdrawal->payoutAccount?->account_holder_name,
                ]),
            'withdrawal_history' => WithdrawalRequest::query()
                ->whereIn('status', ['paid', 'rejected'])
                ->with(['cleaner', 'payoutAccount', 'events'])
                ->latest('processed_at')
                ->paginate(20)
                ->through(fn ($withdrawal) => [
                    'id' => $withdrawal->id,
                    'cleaner' => $withdrawal->cleaner?->name,
                    'amount' => $withdrawal->amount,
                    'status' => $withdrawal->status,
                    'provider_name' => $withdrawal->payoutAccount?->provider_name,
                    'account_number' => $withdrawal->payoutAccount?->account_number,
                    'admin_note' => $withdrawal->admin_note,
                    'processed_at' => $withdrawal->processed_at,
                    'events' => $withdrawal->events->map(fn ($event) => [
                        'old_status' => $event->old_status,
                        'new_status' => $event->new_status,
                        'note' => $event->note,
                        'created_at' => $event->created_at,
                    ]),
                ]),
        ]]);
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
        $settings = $policyService->update($request->user(), $validated);

        return response()->json(['data' => $settings->fresh()]);
    }

    public function verifyHonor(int $honorarium, Request $request, CleanerWalletService $walletService)
    {
        $verified = $walletService->verifyHonorarium(
            CleanerHonorarium::findOrFail($honorarium),
            $request->user()
        );

        return response()->json(['data' => [
            'id' => $verified->id,
            'payment_status' => $verified->payment_status,
            'verified_at' => $verified->verified_at,
            'cleaner_amount' => $verified->cleaner_amount,
        ]]);
    }

    public function updateWithdrawal(int $withdrawal, Request $request, CleanerWalletService $walletService)
    {
        $validated = $request->validate([
            'status' => ['required', 'in:approved,processing,paid,rejected'],
            'admin_note' => ['nullable', 'string', 'max:1000', 'required_if:status,rejected'],
            'transfer_completed' => ['nullable', 'boolean'],
        ]);
        $updated = $walletService->processWithdrawal(
            WithdrawalRequest::findOrFail($withdrawal),
            $request->user(),
            $validated['status'],
            $validated['admin_note'] ?? null,
            $request->boolean('transfer_completed')
        );

        return response()->json(['data' => [
            'id' => $updated->id,
            'status' => $updated->status,
            'amount' => $updated->amount,
            'processed_at' => $updated->processed_at,
            'admin_note' => $updated->admin_note,
        ]]);
    }
}
