<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Cleaner;
use App\Models\CleanerAssignment;
use App\Models\CleanerHonorarium;
use App\Models\Material;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CleanerApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_cleaner_can_login_and_read_own_profile(): void
    {
        [$user, $cleaner] = $this->createCleaner();
        $password = 'cleaner-test-password';
        $user->forceFill(['password' => Hash::make($password)])->save();

        $response = $this->postJson('/api/cleaner/auth/login', [
            'email' => $user->email,
            'password' => $password,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.user.id', $cleaner->id)
            ->assertJsonPath('data.user.email', $user->email)
            ->assertJsonStructure(['data' => ['token', 'token_type', 'user']]);

        $this->withToken($response->json('data.token'))
            ->getJson('/api/cleaner/profile')
            ->assertOk()
            ->assertJsonPath('data.id', $cleaner->id);
    }

    public function test_customer_cannot_login_to_cleaner_api_or_open_customer_dashboard_as_cleaner(): void
    {
        $customer = User::factory()->create([
            'email' => 'customer-api@example.invalid',
            'password' => Hash::make('customer-api-password'),
            'role' => 'customer',
        ]);

        $this->postJson('/api/cleaner/auth/login', [
            'email' => $customer->email,
            'password' => 'customer-api-password',
        ])->assertForbidden();

        $this->actingAs($customer, 'cleaner')
            ->get('/cleaner/dashboard')
            ->assertForbidden();
    }

    public function test_tasks_are_scoped_to_the_authenticated_cleaner(): void
    {
        [$firstUser, $firstCleaner] = $this->createCleaner();
        [, $secondCleaner] = $this->createCleaner();
        $firstAssignment = $this->createAssignment($firstCleaner);
        $secondAssignment = $this->createAssignment($secondCleaner);

        Sanctum::actingAs($firstUser, ['cleaner']);

        $this->getJson('/api/cleaner/tasks')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $firstAssignment->id);

        $this->getJson("/api/cleaner/tasks/{$secondAssignment->id}")
            ->assertNotFound();
    }

    public function test_task_transitions_require_stage_photos_and_update_order_status(): void
    {
        Storage::fake('local');
        [$user, $cleaner] = $this->createCleaner();
        $assignment = $this->createAssignment($cleaner);
        Sanctum::actingAs($user, ['cleaner']);

        $this->patchJson("/api/cleaner/tasks/{$assignment->id}/status", ['status' => 'selesai'])
            ->assertUnprocessable();
        $this->assertSame('menunggu', $assignment->fresh()->status);
        $this->assertDatabaseCount('task_status_history', 0);

        $this->patchJson("/api/cleaner/tasks/{$assignment->id}/status", ['status' => 'dikerjakan'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
        $this->assertSame('dikonfirmasi', $assignment->order->fresh()->status);

        $this->postJson("/api/cleaner/tasks/{$assignment->id}/photos", [
            'photo_type' => 'before',
            'photo' => UploadedFile::fake()->image('before.jpg'),
        ])->assertCreated();

        $this->patchJson("/api/cleaner/tasks/{$assignment->id}/status", ['status' => 'dikerjakan'])
            ->assertOk()
            ->assertJsonPath('data.status', 'dikerjakan');
        $this->assertSame('dikerjakan', $assignment->order->fresh()->status);

        $this->patchJson("/api/cleaner/tasks/{$assignment->id}/status", [
            'status' => 'selesai',
            'notes' => 'Pekerjaan sudah selesai.',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('status');
        $this->assertSame('dikerjakan', $assignment->fresh()->status);

        $this->postJson("/api/cleaner/tasks/{$assignment->id}/photos", [
            'photo_type' => 'after',
            'photo' => UploadedFile::fake()->image('after.jpg'),
        ])->assertCreated();
        $this->patchJson("/api/cleaner/tasks/{$assignment->id}/status", [
            'status' => 'selesai',
            'notes' => 'Pekerjaan sudah selesai.',
        ])->assertOk()->assertJsonPath('data.status', 'selesai');

        $this->assertSame('selesai', $assignment->order->fresh()->status);
        $this->assertDatabaseCount('task_status_history', 2);
        $this->assertDatabaseHas('task_status_history', [
            'assignment_id' => $assignment->id,
            'status' => 'selesai',
            'notes' => 'Pekerjaan sudah selesai.',
        ]);
    }

    public function test_cleaner_can_upload_and_view_private_task_photos_but_other_cleaners_cannot(): void
    {
        Storage::fake('local');
        [$user, $cleaner] = $this->createCleaner();
        [, $otherCleaner] = $this->createCleaner();
        $assignment = $this->createAssignment($cleaner);
        $otherAssignment = $this->createAssignment($otherCleaner);
        Sanctum::actingAs($user, ['cleaner']);

        $response = $this->postJson("/api/cleaner/tasks/{$assignment->id}/photos", [
            'photo_type' => 'before',
            'photo' => UploadedFile::fake()->createWithContent(
                'before.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l7sAAAAASUVORK5CYII=')
            ),
        ]);

        $response->assertCreated()->assertJsonPath('data.photo_type', 'before');
        $photoId = $response->json('data.id');
        $photo = $assignment->photos()->findOrFail($photoId);
        Storage::disk('local')->assertExists($photo->file_path);

        $this->get("/api/cleaner/tasks/{$assignment->id}/photos/{$photoId}")
            ->assertOk();
        $this->getJson("/api/cleaner/tasks/{$otherAssignment->id}/photos/{$photoId}")
            ->assertNotFound();
    }

    public function test_photo_type_and_image_are_validated(): void
    {
        [$user, $cleaner] = $this->createCleaner();
        $assignment = $this->createAssignment($cleaner);
        Sanctum::actingAs($user, ['cleaner']);

        $this->postJson("/api/cleaner/tasks/{$assignment->id}/photos", [
            'photo_type' => 'during',
            'photo' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain'),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['photo_type', 'photo']);
    }

    public function test_history_and_honorariums_are_limited_to_the_cleaner(): void
    {
        [$user, $cleaner] = $this->createCleaner();
        [, $otherCleaner] = $this->createCleaner();
        $assignment = $this->createAssignment($cleaner, 'selesai');
        $this->createAssignment($otherCleaner, 'selesai');
        $assignment->statusHistory()->create([
            'status' => 'selesai',
            'changed_at' => now(),
            'notes' => 'Test history.',
        ]);
        CleanerHonorarium::create([
            'order_id' => $assignment->order_id,
            'cleaner_id' => $cleaner->id,
            'service_price' => 10000,
            'cleaner_percentage' => 60,
            'cleaner_amount' => 6000,
            'company_amount' => 4000,
            'payment_status' => 'pending',
        ]);

        Sanctum::actingAs($user, ['cleaner']);

        $this->getJson("/api/cleaner/tasks/{$assignment->id}/history")
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->getJson('/api/cleaner/history')
            ->assertOk()
            ->assertJsonCount(1, 'data');
        $this->getJson('/api/cleaner/honorariums')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.cleaner_amount', 6000);
    }

    public function test_issue_reports_are_limited_to_the_authenticated_cleaner(): void
    {
        [$user, $cleaner] = $this->createCleaner();
        [, $otherCleaner] = $this->createCleaner();
        $ownedAssignment = $this->createAssignment($cleaner);
        $otherAssignment = $this->createAssignment($otherCleaner);
        Sanctum::actingAs($user, ['cleaner']);

        $this->postJson("/api/cleaner/tasks/{$otherAssignment->id}/issues", [
            'issue_type' => 'lainnya',
            'description' => 'Not my assignment.',
        ])->assertNotFound();

        $response = $this->postJson("/api/cleaner/tasks/{$ownedAssignment->id}/issues", [
            'issue_type' => 'lokasi_tidak_dapat_diakses',
            'description' => 'Pintu lokasi terkunci.',
        ]);
        $response->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.assignment_id', $ownedAssignment->id);

        $issueId = $response->json('data.id');
        $this->getJson('/api/cleaner/issues')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("/api/cleaner/issues/{$issueId}")->assertOk();
        $this->deleteJson("/api/cleaner/issues/{$issueId}")->assertStatus(405);
    }

    public function test_inventory_api_is_assignment_scoped_and_uses_the_service_catalog(): void
    {
        [$user, $cleaner] = $this->createCleaner();
        [, $otherCleaner] = $this->createCleaner();
        $assignment = $this->createAssignment($cleaner);
        $otherAssignment = $this->createAssignment($otherCleaner);
        $material = Material::create([
            'name' => 'API checklist solution',
            'unit' => 'bottle',
            'is_active' => true,
        ]);
        $assignment->order->service->materials()->attach($material->id, ['quantity_required' => 2]);
        Sanctum::actingAs($user, ['cleaner']);

        $response = $this->getJson("/api/cleaner/tasks/{$assignment->id}/inventory");
        $response->assertOk()
            ->assertJsonPath('data.0.name', 'API checklist solution')
            ->assertJsonPath('data.0.quantity_required', 2);
        $usageId = $response->json('data.0.id');

        $this->patchJson("/api/cleaner/tasks/{$assignment->id}/inventory/{$usageId}", [
            'status' => 'prepared',
            'quantity_prepared' => 2,
        ])->assertOk()->assertJsonPath('data.status', 'prepared');

        $this->patchJson("/api/cleaner/tasks/{$otherAssignment->id}/inventory/{$usageId}", [
            'status' => 'prepared',
            'quantity_prepared' => 2,
        ])->assertNotFound();
    }

    private function createCleaner(): array
    {
        $user = User::factory()->create([
            'email' => Str::uuid().'@example.invalid',
            'role' => 'cleaner',
        ]);
        $cleaner = Cleaner::create([
            'user_id' => $user->id,
            'name' => 'Test Cleaner',
            'phone' => '0800000000',
            'is_active' => true,
        ]);

        return [$user, $cleaner];
    }

    private function createAssignment(Cleaner $cleaner, string $status = 'menunggu'): CleanerAssignment
    {
        $admin = Admin::create([
            'name' => 'Test Admin',
            'email' => Str::uuid().'@example.invalid',
            'password' => Hash::make(Str::random(24)),
        ]);
        $service = Service::create([
            'name' => 'Test Service',
            'description' => 'Cleaner feature test service.',
            'price' => 10000,
            'is_active' => true,
        ]);
        $order = Order::create([
            'order_number' => 'KC-TEST-'.Str::uuid(),
            'service_id' => $service->id,
            'mahasiswa_name' => 'Test Customer',
            'mahasiswa_phone' => '08123456789',
            'mahasiswa_address' => 'Test address',
            'booking_date' => today()->toDateString(),
            'booking_time' => '12:00:00',
            'status' => 'dikonfirmasi',
            'points_awarded' => false,
            'is_free' => false,
        ]);

        return CleanerAssignment::create([
            'order_id' => $order->id,
            'cleaner_id' => $cleaner->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'status' => $status,
        ]);
    }
}
