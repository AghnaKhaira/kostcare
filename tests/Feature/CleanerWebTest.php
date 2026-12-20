<?php

namespace Tests\Feature;

use App\Models\Cleaner;
use App\Models\CleanerAssignment;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class CleanerWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_cleaner_can_register_and_then_log_in(): void
    {
        $this->get(route('cleaner.login'))
            ->assertOk()
            ->assertSee(route('cleaner.register'), false);

        $this->post(route('cleaner.register.submit'), [
            'name' => 'Cleaner Registration Test',
            'email' => 'new-cleaner@example.invalid',
            'phone' => '08123456789',
            'password' => 'secure-cleaner-password',
            'password_confirmation' => 'secure-cleaner-password',
        ])
            ->assertRedirect(route('cleaner.login'))
            ->assertSessionHas('success');

        $user = User::where('email', 'new-cleaner@example.invalid')->firstOrFail();
        $this->assertSame('cleaner', $user->role);
        $this->assertTrue(Hash::check('secure-cleaner-password', $user->password));
        $this->assertTrue($user->cleaner->is_active);
        $this->assertSame('08123456789', $user->cleaner->phone);

        $this->post(route('cleaner.login.submit'), [
            'email' => $user->email,
            'password' => 'secure-cleaner-password',
        ])->assertRedirect(route('cleaner.dashboard'));

        $this->assertAuthenticatedAs($user, 'cleaner');
    }

    public function test_cleaner_registration_rejects_short_or_unconfirmed_password(): void
    {
        $this->from(route('cleaner.register'))
            ->post(route('cleaner.register.submit'), [
                'name' => 'Invalid Cleaner',
                'email' => 'invalid-cleaner@example.invalid',
                'phone' => '08123456789',
                'password' => 'short',
                'password_confirmation' => 'different',
            ])
            ->assertRedirect(route('cleaner.register'))
            ->assertSessionHasErrors(['password']);

        $this->assertDatabaseMissing('users', ['email' => 'invalid-cleaner@example.invalid']);
    }

    public function test_cleaner_can_log_in_and_view_their_dashboard(): void
    {
        $user = User::factory()->create([
            'email' => 'cleaner-web@example.invalid',
            'password' => Hash::make('cleaner-web-password'),
            'role' => 'cleaner',
        ]);
        $cleaner = Cleaner::create([
            'user_id' => $user->id,
            'name' => 'Cleaner Web Test',
            'phone' => '0800000000',
            'is_active' => true,
        ]);

        $response = $this->post('/cleaner/login', [
            'email' => $user->email,
            'password' => 'cleaner-web-password',
        ]);

        $response->assertRedirect(route('cleaner.dashboard'));
        $this->assertAuthenticatedAs($user, 'cleaner');

        $this->get(route('cleaner.dashboard'))
            ->assertOk()
            ->assertSee($cleaner->name)
            ->assertSee('Belum ada tugas');
    }

    public function test_customer_and_admin_sessions_cannot_open_cleaner_routes(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer, 'cleaner')
            ->get(route('cleaner.dashboard'))
            ->assertForbidden();
    }

    public function test_cleaner_task_page_does_not_expose_another_cleaners_assignment(): void
    {
        $firstUser = User::factory()->create(['role' => 'cleaner']);
        $firstCleaner = Cleaner::create([
            'user_id' => $firstUser->id,
            'name' => 'Cleaner One',
            'phone' => '0800000001',
            'is_active' => true,
        ]);
        $otherUser = User::factory()->create(['role' => 'cleaner']);
        $otherCleaner = Cleaner::create([
            'user_id' => $otherUser->id,
            'name' => 'Cleaner Two',
            'phone' => '0800000002',
            'is_active' => true,
        ]);
        $assignment = $this->createAssignment($otherCleaner);

        $this->actingAs($firstUser, 'cleaner')
            ->get(route('cleaner.tasks.show', $assignment))
            ->assertNotFound();
    }

    private function createAssignment(Cleaner $cleaner): CleanerAssignment
    {
        $admin = \App\Models\Admin::create([
            'name' => 'Test Admin',
            'email' => Str::uuid().'@example.invalid',
            'password' => Hash::make(Str::random(24)),
        ]);
        $service = Service::create([
            'name' => 'Test Service',
            'price' => 10000,
            'is_active' => true,
        ]);
        $order = \App\Models\Order::create([
            'order_number' => 'KC-WEB-'.Str::uuid(),
            'service_id' => $service->id,
            'mahasiswa_name' => 'Test Customer',
            'mahasiswa_phone' => '08123456789',
            'mahasiswa_address' => 'Test address',
            'booking_date' => today()->toDateString(),
            'booking_time' => '12:00:00',
            'status' => 'dikonfirmasi',
        ]);

        return CleanerAssignment::create([
            'order_id' => $order->id,
            'cleaner_id' => $cleaner->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'status' => 'menunggu',
        ]);
    }
}
