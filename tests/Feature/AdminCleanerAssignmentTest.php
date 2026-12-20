<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Cleaner;
use App\Models\CleanerAssignment;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminCleanerAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_assign_an_active_cleaner_and_assignment_history_is_created(): void
    {
        $admin = $this->createAdmin();
        $cleaner = $this->createCleaner();
        $order = $this->createOrder();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.assign-cleaner', $order), ['cleaner_id' => $cleaner->id])
            ->assertRedirect()
            ->assertSessionHas('success');

        $assignment = CleanerAssignment::query()->sole();
        $this->assertSame($admin->id, $assignment->assigned_by);
        $this->assertSame($cleaner->id, $assignment->cleaner_id);
        $this->assertSame('menunggu', $assignment->status);
        $this->assertDatabaseHas('task_status_history', [
            'assignment_id' => $assignment->id,
            'status' => 'menunggu',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.assign-cleaner', $order), ['cleaner_id' => $cleaner->id])
            ->assertSessionHasErrors('order');
        $this->assertSame(1, CleanerAssignment::query()->count());
    }

    public function test_admin_cancelling_order_cancels_active_assignment_and_records_history(): void
    {
        $admin = $this->createAdmin();
        $cleaner = $this->createCleaner();
        $order = $this->createOrder();
        $assignment = CleanerAssignment::create([
            'order_id' => $order->id,
            'cleaner_id' => $cleaner->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'status' => 'dikerjakan',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.update-status', $order), ['status' => 'dibatalkan'])
            ->assertRedirect();

        $this->assertSame('dibatalkan', $assignment->fresh()->status);
        $this->assertDatabaseHas('task_status_history', [
            'assignment_id' => $assignment->id,
            'status' => 'dibatalkan',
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

    private function createOrder(): Order
    {
        $service = Service::create([
            'name' => 'Test Service',
            'price' => 10000,
            'is_active' => true,
        ]);

        return Order::create([
            'order_number' => 'KC-ADMIN-'.Str::uuid(),
            'service_id' => $service->id,
            'mahasiswa_name' => 'Test Customer',
            'mahasiswa_phone' => '08123456789',
            'mahasiswa_address' => 'Test address',
            'booking_date' => today()->toDateString(),
            'booking_time' => '12:00:00',
            'status' => 'dikonfirmasi',
        ]);
    }
}
