<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationCompatibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_login_page_links_to_cleaner_login(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('cleaner.login'), false)
            ->assertSee('Masuk sebagai Petugas Kebersihan');
    }

    public function test_customer_login_remains_available(): void
    {
        $user = User::factory()->create([
            'email' => 'customer-login@example.invalid',
            'password' => Hash::make('test-customer-password'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'test-customer-password',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_admin_login_remains_on_its_separate_guard(): void
    {
        $admin = Admin::create([
            'name' => 'Test Admin',
            'email' => 'admin-login@example.invalid',
            'password' => Hash::make('test-admin-password'),
        ]);

        $response = $this->post(route('admin.login.submit'), [
            'email' => $admin->email,
            'password' => 'test-admin-password',
        ]);

        $response->assertRedirect('/admin/dashboard');
        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_authenticated_admin_visiting_login_is_redirected_to_admin_dashboard(): void
    {
        $admin = Admin::create([
            'name' => 'Test Admin',
            'email' => 'authenticated-admin@example.invalid',
            'password' => Hash::make('test-admin-password'),
        ]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.login'))
            ->assertRedirect(route('admin.dashboard'));
    }
}
