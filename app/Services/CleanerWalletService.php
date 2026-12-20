<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Cleaner;
use App\Models\CleanerHonorarium;
use App\Models\CleanerPayoutAccount;
use App\Models\CleanerWallet;
use App\Models\WalletTransaction;
use App\Models\WithdrawalRequest;
use App\Models\WithdrawalRequestEvent;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

class CleanerWalletService
{
    public function walletFor(Cleaner $cleaner): CleanerWallet
    {
        return CleanerWallet::firstOrCreate(['cleaner_id' => $cleaner->getKey()]);
    }

    public function summary(Cleaner $cleaner): array
    {
        $wallet = $this->walletFor($cleaner);
        $credit = $wallet->transactions()
            ->whereIn('transaction_type', ['honor_credit', 'adjustment_credit'])
            ->whereIn('status', ['available', 'completed'])
            ->sum('amount');
        $debit = $wallet->transactions()
            ->whereIn('transaction_type', ['withdrawal_debit', 'adjustment_debit'])
            ->whereIn('status', ['pending', 'completed'])
            ->sum('amount');

        if ($debit > $credit) {
            throw new LogicException('Saldo wallet tercatat negatif; transaksi harus diperiksa Admin.');
        }

        return [
            'wallet' => $wallet,
            'available_balance' => (int) ($credit - $debit),
            'pending_balance' => (int) $wallet->transactions()
                ->where('transaction_type', 'honor_credit')
                ->where('status', 'pending')
                ->sum('amount'),
            'earned_total' => (int) $cleaner->honorariums()->sum('cleaner_amount'),
            'withdrawn_total' => (int) $wallet->transactions()
                ->where('transaction_type', 'withdrawal_debit')
                ->where('status', 'completed')
                ->sum('amount'),
        ];
    }

    public function recordPendingHonor(CleanerHonorarium $honorarium): WalletTransaction
    {
        $wallet = $this->walletFor($honorarium->cleaner);
        CleanerWallet::query()->lockForUpdate()->findOrFail($wallet->getKey());

        return WalletTransaction::firstOrCreate(
            ['honorarium_id' => $honorarium->getKey()],
            [
                'wallet_id' => $wallet->getKey(),
                'transaction_type' => 'honor_credit',
                'amount' => $honorarium->cleaner_amount,
                'description' => 'Honor menunggu verifikasi Admin untuk pesanan '.$honorarium->order?->order_number,
                'status' => 'pending',
            ]
        );
    }

    public function verifyHonorarium(CleanerHonorarium $honorarium, Admin $admin): CleanerHonorarium
    {
        return DB::transaction(function () use ($honorarium, $admin) {
            $lockedHonorarium = CleanerHonorarium::query()->lockForUpdate()->findOrFail($honorarium->getKey());
            if ($lockedHonorarium->payment_status !== 'pending') {
                throw ValidationException::withMessages([
                    'honorarium' => 'Honor ini sudah pernah diverifikasi.',
                ]);
            }

            $wallet = $this->walletFor($lockedHonorarium->cleaner);
            CleanerWallet::query()->lockForUpdate()->findOrFail($wallet->getKey());
            $transaction = WalletTransaction::query()
                ->where('honorarium_id', $lockedHonorarium->getKey())
                ->lockForUpdate()
                ->first();

            if (! $transaction) {
                $transaction = WalletTransaction::create([
                    'wallet_id' => $wallet->getKey(),
                    'honorarium_id' => $lockedHonorarium->getKey(),
                    'transaction_type' => 'honor_credit',
                    'amount' => $lockedHonorarium->cleaner_amount,
                    'description' => 'Honor terverifikasi untuk pesanan '.$lockedHonorarium->order?->order_number,
                    'status' => 'available',
                    'available_at' => now(),
                ]);
            } elseif ($transaction->status === 'pending') {
                $transaction->update(['status' => 'available', 'available_at' => now()]);
            } elseif ($transaction->status !== 'available') {
                throw new LogicException('Transaksi honor tidak berada pada status yang dapat diverifikasi.');
            }

            $lockedHonorarium->update([
                'payment_status' => 'paid',
                'verified_by' => $admin->getKey(),
                'verified_at' => now(),
                'paid_at' => now(),
            ]);

            return $lockedHonorarium->fresh(['order.service', 'cleaner']);
        });
    }

    public function requestWithdrawal(
        Cleaner $cleaner,
        CleanerPayoutAccount $payoutAccount,
        int $amount
    ): WithdrawalRequest {
        if ((int) $payoutAccount->cleaner_id !== (int) $cleaner->getKey()) {
            abort(404);
        }

        return DB::transaction(function () use ($cleaner, $payoutAccount, $amount) {
            $wallet = $this->walletFor($cleaner);
            $wallet = CleanerWallet::query()->lockForUpdate()->findOrFail($wallet->getKey());
            $availableBalance = $this->summary($cleaner)['available_balance'];

            if ($amount > $availableBalance) {
                throw ValidationException::withMessages([
                    'amount' => 'Saldo tersedia tidak mencukupi untuk pencairan ini.',
                ]);
            }

            $withdrawal = WithdrawalRequest::create([
                'cleaner_id' => $cleaner->getKey(),
                'payout_account_id' => $payoutAccount->getKey(),
                'amount' => $amount,
                'status' => 'pending',
            ]);
            WalletTransaction::create([
                'wallet_id' => $wallet->getKey(),
                'withdrawal_request_id' => $withdrawal->getKey(),
                'transaction_type' => 'withdrawal_debit',
                'amount' => $amount,
                'description' => 'Saldo dicadangkan untuk pencairan #'.$withdrawal->getKey(),
                'status' => 'pending',
            ]);
            WithdrawalRequestEvent::create([
                'withdrawal_request_id' => $withdrawal->getKey(),
                'new_status' => 'pending',
                'note' => 'Pengajuan pencairan dibuat oleh Cleaner.',
                'created_at' => now(),
            ]);

            return $withdrawal->fresh(['payoutAccount']);
        });
    }

    public function processWithdrawal(
        WithdrawalRequest $withdrawal,
        Admin $admin,
        string $nextStatus,
        ?string $note,
        bool $transferCompleted
    ): WithdrawalRequest {
        return DB::transaction(function () use ($withdrawal, $admin, $nextStatus, $note, $transferCompleted) {
            $lockedWithdrawal = WithdrawalRequest::query()->lockForUpdate()->findOrFail($withdrawal->getKey());
            $allowedTransitions = [
                'pending' => ['approved', 'rejected'],
                'approved' => ['processing', 'rejected'],
                'processing' => ['paid'],
            ];
            if (! in_array($nextStatus, $allowedTransitions[$lockedWithdrawal->status] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Perubahan status pencairan tidak sesuai alur.',
                ]);
            }
            if ($nextStatus === 'paid' && ! $transferCompleted) {
                throw ValidationException::withMessages([
                    'transfer_completed' => 'Konfirmasi bahwa transfer benar-benar sudah dilakukan.',
                ]);
            }
            if ($nextStatus === 'rejected' && blank($note)) {
                throw ValidationException::withMessages([
                    'admin_note' => 'Alasan penolakan wajib dicatat.',
                ]);
            }

            $wallet = CleanerWallet::query()
                ->where('cleaner_id', $lockedWithdrawal->cleaner_id)
                ->lockForUpdate()
                ->firstOrFail();
            $transaction = WalletTransaction::query()
                ->where('withdrawal_request_id', $lockedWithdrawal->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $oldStatus = $lockedWithdrawal->status;
            $lockedWithdrawal->update([
                'status' => $nextStatus,
                'admin_note' => $note ?? $lockedWithdrawal->admin_note,
                'processed_at' => in_array($nextStatus, ['paid', 'rejected'], true) ? now() : null,
            ]);

            if ($nextStatus === 'paid') {
                $transaction->update(['status' => 'completed']);
            } elseif ($nextStatus === 'rejected') {
                $transaction->update(['status' => 'reversed']);
            }

            WithdrawalRequestEvent::create([
                'withdrawal_request_id' => $lockedWithdrawal->getKey(),
                'admin_id' => $admin->getKey(),
                'old_status' => $oldStatus,
                'new_status' => $nextStatus,
                'note' => $note,
                'created_at' => now(),
            ]);

            return $lockedWithdrawal->fresh(['cleaner', 'payoutAccount', 'events']);
        });
    }
}
