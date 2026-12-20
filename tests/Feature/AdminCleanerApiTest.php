<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminCleanerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_api_authenticates_admin_and_restricts_cleaner_operations(): void
    {
        $admin = Admin::create([
            'name' => 'API Admin',
            'email' => 'admin-api@example.invalid',
            'password' => Hash::make('admin-api-password'),
        ]);
        $login = $this->postJson('/api/admin/auth/login', [
            'email' => $admin->email,
            'password' => 'admin-api-password',
        ]);
        $login->assertOk()->assertJsonStructure(['data' => ['token', 'token_type', 'user']]);
        $token = $login->json('data.token');

        $this->withToken($token)
            ->getJson('/api/admin/cleaner/finance')
            ->assertOk()
            ->assertJsonPath('data.settings.cleaner_percentage', 60);
        $this->postJson('/api/admin/cleaner/inventory/materials', [
            'name' => 'API test cleaning solution',
            'unit' => 'bottle',
        ])->assertCreated();

        $this->withToken($token)
            ->postJson('/api/admin/auth/logout')
            ->assertNoContent();

        $cleaner = User::factory()->create(['role' => 'cleaner']);
        $cleanerToken = $cleaner->createToken('cleaner-api', ['cleaner'])->plainTextToken;
        Auth::forgetGuards();
        $this->withToken($cleanerToken)
            ->getJson('/api/admin/cleaner/finance')
            ->assertForbidden();
    }

    public function test_admin_api_rejects_bad_credentials_and_percentages_without_new_agreement_version(): void
    {
        $admin = Admin::create([
            'name' => 'API Admin',
            'email' => 'admin-api-2@example.invalid',
            'password' => Hash::make('admin-api-password'),
        ]);
        $this->postJson('/api/admin/auth/login', [
            'email' => $admin->email,
            'password' => 'wrong-password',
        ])->assertUnprocessable();
        $token = $admin->createToken('admin-api', ['admin'])->plainTextToken;

        $this->withToken($token)
            ->putJson('/api/admin/cleaner/finance/settings', [
                'cleaner_percentage' => 55,
                'company_percentage' => 45,
                'agreement_version' => '1.0',
                'payment_cycle' => 'weekly',
                'payment_day_of_week' => 1,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['agreement_version']);

        $this->withToken($token)
            ->putJson('/api/admin/cleaner/finance/settings', [
                'cleaner_percentage' => 55,
                'company_percentage' => 45,
                'agreement_version' => '1.1',
                'payment_cycle' => 'weekly',
                'payment_day_of_week' => 5,
            ])
            ->assertOk()
            ->assertJsonPath('data.cleaner_percentage', 55)
            ->assertJsonPath('data.company_percentage', 45)
            ->assertJsonPath('data.agreement_version', '1.1')
            ->assertJsonPath('data.payment_day_of_week', 5);
        $this->assertDatabaseCount('cleaner_compensation_setting_histories', 2);
    }
}
