<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Cleaner;
use App\Models\CleanerAssignment;
use App\Models\CleanerHonorarium;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminWebManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_services_without_deleting_service_history(): void
    {
        $admin = $this->createAdmin();
        $this->actingAs($admin, 'admin')
            ->get(route('admin.services.index'))
            ->assertOk()
            ->assertSee('Kelola Layanan');

        $this->post(route('admin.services.store'), [
            'name' => 'Deep Clean',
            'description' => 'Pembersihan menyeluruh',
            'price' => 150000,
            'is_active' => 1,
        ])->assertRedirect();
        $service = Service::query()->where('name', 'Deep Clean')->firstOrFail();

        $this->patch(route('admin.services.update', $service), [
            'name' => 'Deep Clean Plus',
            'description' => 'Termasuk area tambahan',
            'price' => 175000,
            'is_active' => 1,
        ])->assertRedirect();

        $this->delete(route('admin.services.destroy', $service))->assertRedirect();

        $this->assertDatabaseHas('services', [
            'id' => $service->id,
            'name' => 'Deep Clean Plus',
            'is_active' => false,
        ]);
    }

    public function test_admin_can_view_and_filter_orders_and_validate_one(): void
    {
        $admin = $this->createAdmin();
        $order = $this->createOrder('pending', '10:00:00');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Total Pesanan')
            ->assertSee('onchange="this.form.requestSubmit()"', false)
            ->assertSee($order->order_number);

        $this->get(route('admin.orders.filter', 'pending'))
            ->assertOk()
            ->assertSee($order->order_number);

        $this->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Validasi pesanan');

        $this->post(route('admin.orders.validate', $order))
            ->assertRedirect(route('admin.orders.show', $order));

        $this->assertSame('dikonfirmasi', $order->fresh()->status);
    }

    public function test_admin_can_search_and_filter_orders_by_service_and_booking_date(): void
    {
        $admin = $this->createAdmin();
        $matchingOrder = $this->createOrder('pending', '10:00:00');
        $otherOrder = $this->createOrder('selesai', '11:00:00');
        $otherOrder->update(['booking_date' => today()->addDay()]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.index', [
                'search' => $matchingOrder->order_number,
                'service_id' => $matchingOrder->service_id,
                'date_from' => today()->toDateString(),
                'date_to' => today()->toDateString(),
                'status' => 'pending',
            ]))
            ->assertOk()
            ->assertSee($matchingOrder->order_number)
            ->assertDontSee($otherOrder->order_number);
    }

    public function test_admin_assignment_rejects_a_cleaner_with_a_conflicting_schedule(): void
    {
        $admin = $this->createAdmin();
        $cleaner = $this->createCleaner();
        $unverifiedOrder = $this->createOrder('pending', '10:00:00');
        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.assign-cleaner', $unverifiedOrder), ['cleaner_id' => $cleaner->id])
            ->assertSessionHasErrors('order');

        $existingOrder = $this->createOrder('dikonfirmasi', '12:00:00');
        CleanerAssignment::create([
            'order_id' => $existingOrder->id,
            'cleaner_id' => $cleaner->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'status' => 'menunggu',
        ]);
        $conflictingOrder = $this->createOrder('dikonfirmasi', '12:00:00');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.assign-cleaner', $conflictingOrder), ['cleaner_id' => $cleaner->id])
            ->assertSessionHasErrors('cleaner_id');

        $this->assertSame(1, CleanerAssignment::query()->count());
        $this->assertSame('dikonfirmasi', $conflictingOrder->fresh()->status);

        $availableOrder = $this->createOrder('dikonfirmasi', '15:00:00');
        $this->post(route('admin.orders.assign-cleaner', $availableOrder), ['cleaner_id' => $cleaner->id])
            ->assertSessionHas('success');

        $this->assertSame('dikonfirmasi', $availableOrder->fresh()->status);
        $this->assertSame(2, CleanerAssignment::query()->count());

        $anotherCleaner = $this->createCleaner();
        $this->post(route('admin.orders.assign-cleaner', $availableOrder), ['cleaner_id' => $anotherCleaner->id])
            ->assertSessionHasErrors('order');
        $this->assertSame(2, CleanerAssignment::query()->count());
    }

    public function test_admin_cannot_request_a_new_schedule_when_a_cleaner_is_available(): void
    {
        $admin = $this->createAdmin();
        $this->createCleaner();
        $order = $this->createOrder('pending', '10:00:00');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.request-reschedule', $order))
            ->assertSessionHasErrors('order');

        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_admin_can_reassign_and_release_before_work_starts_only(): void
    {
        $admin = $this->createAdmin();
        $firstCleaner = $this->createCleaner();
        $replacementCleaner = $this->createCleaner();
        $order = $this->createOrder('dikonfirmasi', '09:00:00');
        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.assign-cleaner', $order), ['cleaner_id' => $firstCleaner->id])
            ->assertSessionHas('success');
        $assignment = CleanerAssignment::query()->sole();

        $this->patch(route('admin.assignments.update', $assignment), [
            'cleaner_id' => $replacementCleaner->id,
            'notes' => 'Pengganti tersedia',
        ])->assertSessionHas('success');
        $this->assertSame($replacementCleaner->id, $assignment->fresh()->cleaner_id);
        $this->assertDatabaseHas('task_status_history', [
            'assignment_id' => $assignment->id,
            'status' => 'menunggu',
        ]);

        $this->delete(route('admin.assignments.destroy', $assignment))
            ->assertSessionHas('success');
        $this->assertSame('dibatalkan', $assignment->fresh()->status);

        $assignment->update(['status' => 'dikerjakan']);
        $this->delete(route('admin.assignments.destroy', $assignment))
            ->assertSessionHasErrors('assignment');
        $this->patch(route('admin.assignments.update', $assignment), [
            'cleaner_id' => $firstCleaner->id,
        ])->assertSessionHasErrors('assignment');
    }

    public function test_admin_can_manage_cleaner_accounts_and_cannot_delete_account_with_assignments(): void
    {
        $admin = $this->createAdmin();
        $this->actingAs($admin, 'admin')
            ->get(route('admin.cleaners.index'))
            ->assertOk()
            ->assertSee('Kelola Akun Cleaner');

        $this->post(route('admin.cleaners.store'), [
            'name' => 'Cleaner Baru',
            'email' => 'cleaner-new@example.test',
            'phone' => '0811111111',
            'password' => 'password-very-long',
            'password_confirmation' => 'password-very-long',
        ])->assertSessionHas('success');
        $newCleaner = Cleaner::query()->where('name', 'Cleaner Baru')->firstOrFail();

        $this->patch(route('admin.cleaners.update', $newCleaner), [
            'name' => 'Cleaner Diperbarui',
            'email' => 'cleaner-updated@example.test',
            'phone' => '0822222222',
            'is_active' => 1,
        ])->assertSessionHas('success');
        $this->assertSame('cleaner-updated@example.test', $newCleaner->user->fresh()->email);
        $this->assertSame('Cleaner Diperbarui', $newCleaner->fresh()->name);

        $this->delete(route('admin.cleaners.destroy', $newCleaner))
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('cleaners', ['id' => $newCleaner->id]);
        $this->assertDatabaseMissing('users', ['email' => 'cleaner-updated@example.test']);

        $cleanerWithAssignment = $this->createCleaner();
        $order = $this->createOrder('dikonfirmasi', '13:00:00');
        CleanerAssignment::create([
            'order_id' => $order->id,
            'cleaner_id' => $cleanerWithAssignment->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'status' => 'dibatalkan',
        ]);
        $this->delete(route('admin.cleaners.destroy', $cleanerWithAssignment))
            ->assertSessionHasErrors('cleaner');
        $this->assertDatabaseHas('cleaners', ['id' => $cleanerWithAssignment->id]);
    }

    public function test_completed_orders_cannot_be_cancelled_through_status_update(): void
    {
        $admin = $this->createAdmin();
        $order = $this->createOrder('selesai', '10:30:00');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.update-status', $order), ['status' => 'dibatalkan'])
            ->assertSessionHasErrors('status');
        $this->post(route('admin.orders.cancel', $order))
            ->assertSessionHasErrors('order');

        $this->assertSame('selesai', $order->fresh()->status);
    }

    public function test_admin_can_update_shares_and_verify_honor_using_existing_wallet_workflow(): void
    {
        $admin = $this->createAdmin();
        $cleaner = $this->createCleaner();
        $order = $this->createOrder('selesai', '14:00:00');
        $honorarium = CleanerHonorarium::create([
            'order_id' => $order->id,
            'cleaner_id' => $cleaner->id,
            'service_price' => 100000,
            'cleaner_percentage' => 60,
            'cleaner_amount' => 60000,
            'company_amount' => 40000,
            'payment_status' => 'pending',
        ]);
        $this->assertSame(
            ['cleaner_amount' => 60000, 'company_amount' => 40001],
            CleanerHonorarium::calculateShare(100001, 60)
        );

        $this->actingAs($admin, 'admin')
            ->get(route('admin.honorariums.index'))
            ->assertOk()
            ->assertSee('Kelola Honor Cleaner');

        $this->patch(route('admin.honorariums.percentage'), [
            'cleaner_percentage' => 50,
            'company_percentage' => 50,
            'agreement_version' => '2.0',
        ])->assertRedirect();

        $this->patch(route('admin.honorariums.paid', $honorarium))
            ->assertRedirect();

        $this->assertDatabaseHas('cleaner_honorariums', [
            'id' => $honorarium->id,
            'payment_status' => 'paid',
            'verified_by' => $admin->id,
        ]);
        $this->assertDatabaseHas('wallet_transactions', [
            'honorarium_id' => $honorarium->id,
            'status' => 'available',
        ]);
    }

    private function createAdmin(): Admin
    {
        return Admin::create([
            'name' => 'Test Admin',
            'email' => Str::uuid().'@example.invalid',
            'password' => Hash::make(Str::random(24)),
        ]);
    }

    private function createCleaner(): Cleaner
    {
        $user = User::factory()->create(['role' => 'cleaner']);

        return Cleaner::create([
            'user_id' => $user->id,
            'name' => 'Test Cleaner',
            'phone' => '0800000000',
            'is_active' => true,
        ]);
    }

    private function createOrder(string $status, string $bookingTime): Order
    {
        $service = Service::create([
            'name' => 'Test Service',
            'price' => 100000,
            'is_active' => true,
        ]);

        return Order::create([
            'order_number' => 'KC-ADMIN-'.Str::uuid(),
            'service_id' => $service->id,
            'mahasiswa_name' => 'Test Customer',
            'mahasiswa_phone' => '08123456789',
            'mahasiswa_address' => 'Test address',
            'booking_date' => today()->toDateString(),
            'booking_time' => $bookingTime,
            'status' => $status,
        ]);
    }
}
