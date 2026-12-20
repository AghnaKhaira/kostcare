<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Cleaner;
use App\Models\CleanerAssignment;
use App\Models\CleanerHonorarium;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CleanerFinanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_task_completion_creates_pending_honor_and_admin_verification_credits_it_once(): void
    {
        Storage::fake('local');
        [$admin, $user, $cleaner, $assignment] = $this->createAssignment();
        $assignment->update(['status' => 'menunggu']);

        $this->actingAs($user, 'cleaner')
            ->post(route('cleaner.tasks.photos.store', $assignment), [
                'photo_type' => 'before',
                'photo' => UploadedFile::fake()->image('before.jpg'),
            ])
            ->assertRedirect();
        $this->actingAs($user, 'cleaner')
            ->patch(route('cleaner.tasks.status', $assignment), ['status' => 'dikerjakan'])
            ->assertRedirect();
        $this->post(route('cleaner.tasks.photos.store', $assignment), [
            'photo_type' => 'after',
            'photo' => UploadedFile::fake()->image('after.jpg'),
        ])->assertRedirect();
        $this->patch(route('cleaner.tasks.status', $assignment), ['status' => 'selesai'])
            ->assertRedirect();

        $honorarium = CleanerHonorarium::where('assignment_id', $assignment->id)->firstOrFail();
        $this->assertSame(60000, $honorarium->cleaner_amount);
        $this->assertSame(40000, $honorarium->company_amount);
        $this->assertSame('pending', $honorarium->payment_status);
        $this->assertDatabaseHas('wallet_transactions', [
            'honorarium_id' => $honorarium->id,
            'transaction_type' => 'honor_credit',
            'amount' => 60000,
            'status' => 'pending',
        ]);

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.cleaner-finance.honorariums.verify', $honorarium))
            ->assertRedirect();

        $this->assertSame('paid', $honorarium->fresh()->payment_status);
        $this->assertSame(1, WalletTransaction::where('honorarium_id', $honorarium->id)->count());
        $this->get(route('admin.cleaner-finance.index'))->assertOk();

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.cleaner-finance.honorariums.verify', $honorarium))
            ->assertRedirect()
            ->assertSessionHasErrors('honorarium');

        $this->actingAs($user, 'cleaner')
            ->get(route('cleaner.wallet'))
            ->assertOk()
            ->assertSee('60.000');
    }

    public function test_withdrawal_reserves_balance_until_paid_and_records_admin_transitions(): void
    {
        [$admin, $user, $cleaner, $assignment] = $this->createAssignment();
        $honorarium = CleanerHonorarium::create([
            'order_id' => $assignment->order_id,
            'assignment_id' => $assignment->id,
            'cleaner_id' => $cleaner->id,
            'service_price' => 100000,
            'cleaner_percentage' => 60,
            'cleaner_amount' => 60000,
            'company_amount' => 40000,
            'payment_status' => 'paid',
            'verified_by' => $admin->id,
            'verified_at' => now(),
            'paid_at' => now(),
        ]);
        $wallet = $cleaner->wallet()->create();
        WalletTransaction::create([
            'wallet_id' => $wallet->id,
            'honorarium_id' => $honorarium->id,
            'transaction_type' => 'honor_credit',
            'amount' => 60000,
            'description' => 'Verified test honor.',
            'status' => 'available',
            'available_at' => now(),
        ]);

        $this->actingAs($user, 'cleaner')
            ->post(route('cleaner.payout-accounts.store'), [
                'account_type' => 'bank',
                'provider_name' => 'Bank Example',
                'account_number' => '123456789012',
                'account_holder_name' => 'Test Cleaner',
            ])
            ->assertRedirect();
        $account = $cleaner->payoutAccounts()->firstOrFail();

        $this->post(route('cleaner.withdrawals.store'), [
            'payout_account_id' => $account->id,
            'amount' => 50000,
        ])->assertRedirect();
        $withdrawal = $cleaner->withdrawalRequests()->firstOrFail();
        $this->assertSame(10000, app(\App\Services\CleanerWalletService::class)->summary($cleaner)['available_balance']);
        $this->assertSame(str_repeat('*', 8).'9012', $account->masked_account_number);

        $this->post(route('cleaner.withdrawals.store'), [
            'payout_account_id' => $account->id,
            'amount' => 20000,
        ])->assertRedirect()->assertSessionHasErrors('amount');

        $this->actingAs($admin, 'admin')
            ->patch(route('admin.cleaner-finance.withdrawals.update', $withdrawal), [
                'status' => 'approved',
            ])->assertRedirect();
        $this->patch(route('admin.cleaner-finance.withdrawals.update', $withdrawal), [
            'status' => 'processing',
        ])->assertRedirect();
        $this->patch(route('admin.cleaner-finance.withdrawals.update', $withdrawal), [
            'status' => 'paid',
            'transfer_completed' => '1',
        ])->assertRedirect();

        $this->assertSame('paid', $withdrawal->fresh()->status);
        $this->assertSame('completed', $wallet->transactions()->where('withdrawal_request_id', $withdrawal->id)->firstOrFail()->status);
        $this->assertDatabaseCount('withdrawal_request_events', 4);
        $this->assertSame(10000, app(\App\Services\CleanerWalletService::class)->summary($cleaner)['available_balance']);

        $this->actingAs($user, 'cleaner')
            ->get(route('cleaner.wallet'))
            ->assertOk()
            ->assertSee('********9012')
            ->assertDontSee('123456789012');
    }

    public function test_wallet_api_masks_account_number_and_rejects_unfunded_withdrawal(): void
    {
        [, $user, $cleaner] = $this->createAssignment();
        Sanctum::actingAs($user, ['cleaner']);

        $account = $this->postJson('/api/cleaner/payout-accounts', [
            'account_type' => 'ewallet',
            'provider_name' => 'Wallet Test',
            'account_number' => '123456789012',
            'account_holder_name' => 'Test Cleaner',
        ]);
        $account->assertCreated()
            ->assertJsonPath('data.masked_account_number', '********9012')
            ->assertJsonMissingPath('data.account_number');

        $this->getJson('/api/cleaner/wallet')
            ->assertOk()
            ->assertJsonPath('data.available_balance', 0)
            ->assertJsonPath('data.payout_accounts.0.masked_account_number', '********9012')
            ->assertJsonMissingPath('data.payout_accounts.0.account_number');

        $this->postJson('/api/cleaner/withdrawals', [
            'payout_account_id' => $account->json('data.id'),
            'amount' => 1,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['amount']);
    }

    private function createAssignment(): array
    {
        $admin = Admin::create([
            'name' => 'Finance Admin',
            'email' => Str::uuid().'@example.invalid',
            'password' => Hash::make(Str::random(24)),
        ]);
        $user = User::factory()->create(['role' => 'cleaner']);
        $cleaner = Cleaner::create([
            'user_id' => $user->id,
            'name' => 'Finance Cleaner',
            'phone' => '08123456789',
            'is_active' => true,
        ]);
        $service = Service::create([
            'name' => 'Finance Test Service',
            'price' => 100000,
            'is_active' => true,
        ]);
        $order = Order::create([
            'order_number' => 'KC-FIN-'.Str::uuid(),
            'service_id' => $service->id,
            'service_price_snapshot' => 100000,
            'cleaner_percentage_snapshot' => 60,
            'company_percentage_snapshot' => 40,
            'mahasiswa_name' => 'Finance Customer',
            'mahasiswa_phone' => '08123456789',
            'mahasiswa_address' => 'Finance test address',
            'booking_date' => today()->toDateString(),
            'booking_time' => '12:00:00',
            'status' => 'dikonfirmasi',
        ]);
        $assignment = CleanerAssignment::create([
            'order_id' => $order->id,
            'cleaner_id' => $cleaner->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'status' => 'dikerjakan',
        ]);

        return [$admin, $user, $cleaner, $assignment];
    }
}
