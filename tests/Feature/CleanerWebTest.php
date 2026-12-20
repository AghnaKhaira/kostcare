<?php

namespace Tests\Feature;

use App\Models\Cleaner;
use App\Models\CleanerAgreement;
use App\Models\CleanerAssignment;
use App\Models\CleanerIssue;
use App\Models\Equipment;
use App\Models\Material;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CleanerWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_registration_page_links_to_cleaner_registration(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Daftar sebagai Cleaner')
            ->assertSee(route('cleaner.register'), false);
    }

    public function test_cleaner_can_register_and_then_log_in(): void
    {
        $this->get(route('cleaner.login'))
            ->assertOk()
            ->assertSee(route('cleaner.register'), false);
        $this->get(route('cleaner.register'))
            ->assertOk()
            ->assertSee('Perjanjian Kerja Sama')
            ->assertSee('Cleaner menerima 60%');

        $this->post(route('cleaner.register.submit'), [
            'name' => 'Cleaner Registration Test',
            'email' => 'new-cleaner@example.invalid',
            'phone' => '08123456789',
            'password' => 'secure-cleaner-password',
            'password_confirmation' => 'secure-cleaner-password',
            'agreement_accepted' => '1',
        ])
            ->assertRedirect(route('cleaner.login'))
            ->assertSessionHas('success');

        $user = User::where('email', 'new-cleaner@example.invalid')->firstOrFail();
        $this->assertSame('cleaner', $user->role);
        $this->assertTrue(Hash::check('secure-cleaner-password', $user->password));
        $this->assertTrue($user->cleaner->is_active);
        $this->assertSame('08123456789', $user->cleaner->phone);
        $agreement = CleanerAgreement::where('cleaner_id', $user->cleaner->id)->firstOrFail();
        $this->assertTrue($agreement->agreement_accepted);
        $this->assertSame(60, $agreement->cleaner_percentage);
        $this->assertSame(40, $agreement->company_percentage);
        $this->assertNotNull($agreement->accepted_at);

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
                'agreement_accepted' => '1',
            ])
            ->assertRedirect(route('cleaner.register'))
            ->assertSessionHasErrors(['password']);

        $this->assertDatabaseMissing('users', ['email' => 'invalid-cleaner@example.invalid']);
    }

    public function test_cleaner_registration_requires_agreement_acceptance(): void
    {
        $this->from(route('cleaner.register'))
            ->post(route('cleaner.register.submit'), [
                'name' => 'Unaccepted Cleaner',
                'email' => 'unaccepted-cleaner@example.invalid',
                'phone' => '08123456789',
                'password' => 'secure-cleaner-password',
                'password_confirmation' => 'secure-cleaner-password',
            ])
            ->assertRedirect(route('cleaner.register'))
            ->assertSessionHasErrors(['agreement_accepted']);

        $this->assertDatabaseMissing('users', ['email' => 'unaccepted-cleaner@example.invalid']);
    }

    public function test_signed_agreement_page_is_removed_but_acceptance_is_preserved(): void
    {
        $user = User::factory()->create(['role' => 'cleaner']);
        $cleaner = Cleaner::create([
            'user_id' => $user->id,
            'name' => 'Agreement Cleaner',
            'phone' => '0800000000',
            'is_active' => true,
        ]);
        CleanerAgreement::create([
            'cleaner_id' => $cleaner->id,
            'agreement_version' => '1.0',
            'cleaner_percentage' => 60,
            'company_percentage' => 40,
            'agreement_accepted' => true,
            'agreement_text' => 'Cleaner receives 60%.',
            'accepted_at' => now(),
        ]);

        $this->actingAs($user, 'cleaner')
            ->get('/cleaner/agreement')
            ->assertNotFound();
        $this->get(route('cleaner.dashboard'))
            ->assertOk()
            ->assertDontSee('Perjanjian');
        $this->assertDatabaseHas('cleaner_agreements', [
            'cleaner_id' => $cleaner->id,
            'agreement_accepted' => true,
        ]);
    }

    public function test_admin_service_catalog_is_snapshotted_into_cleaner_checklist(): void
    {
        $cleanerUser = User::factory()->create(['role' => 'cleaner']);
        $cleaner = Cleaner::create([
            'user_id' => $cleanerUser->id,
            'name' => 'Checklist Cleaner',
            'phone' => '0800000000',
            'is_active' => true,
        ]);
        $assignment = $this->createAssignment($cleaner);
        $service = $assignment->order->service;

        $this->actingAs($assignment->admin, 'admin')
            ->post(route('admin.cleaner-inventory.materials.store'), [
                'name' => 'Pembersih lantai',
                'unit' => 'botol',
                'description' => 'Pembersih lantai standar.',
            ])
            ->assertRedirect();
        $material = Material::where('name', 'Pembersih lantai')->firstOrFail();
        $this->post(route('admin.cleaner-inventory.service-materials.store'), [
            'service_id' => $service->id,
            'material_id' => $material->id,
            'quantity_required' => 2,
        ])->assertRedirect();

        $this->post(route('admin.cleaner-inventory.equipments.store'), [
            'name' => 'Pel',
            'description' => 'Pel untuk lantai.',
        ])->assertRedirect();
        $equipment = Equipment::where('name', 'Pel')->firstOrFail();
        $this->post(route('admin.cleaner-inventory.service-equipments.store'), [
            'service_id' => $service->id,
            'equipment_id' => $equipment->id,
            'quantity_required' => 1,
        ])->assertRedirect();

        $this->get(route('admin.cleaner-inventory.index'))->assertOk();
        $this->actingAs($cleanerUser, 'cleaner')
            ->get(route('cleaner.tasks.show', $assignment))
            ->assertOk()
            ->assertSee('Pembersih lantai')
            ->assertSee('Pel');

        $this->actingAs($assignment->admin, 'admin')
            ->patch(route('admin.cleaner-inventory.materials.update', $material), [
                'name' => 'Pembersih lantai versi baru',
                'unit' => 'botol',
                'description' => 'Pembaruan katalog.',
                'is_active' => '1',
            ])
            ->assertRedirect();
        $this->actingAs($cleanerUser, 'cleaner')
            ->get(route('cleaner.tasks.show', $assignment))
            ->assertSee('Pembersih lantai')
            ->assertDontSee('Pembersih lantai versi baru');
        $this->get(route('cleaner.inventory.index'))->assertOk();
        $this->get(route('cleaner.services.index'))->assertOk();

        $usage = $assignment->materialUsages()->where('material_id', $material->id)->firstOrFail();
        $this->patch(route('cleaner.tasks.inventory.update', [$assignment, $usage]), [
            'status' => 'prepared',
            'quantity_prepared' => 2,
        ])->assertRedirect();

        $this->assertSame('prepared', $usage->fresh()->status);
        $this->assertSame(2, $usage->fresh()->quantity_prepared);
        $this->assertDatabaseCount('assignment_material_usages', 2);
    }

    public function test_cleaner_can_report_an_issue_and_admin_resolution_is_audited(): void
    {
        Storage::fake('local');
        $user = User::factory()->create(['role' => 'cleaner']);
        $cleaner = Cleaner::create([
            'user_id' => $user->id,
            'name' => 'Issue Reporter',
            'phone' => '0800000000',
            'is_active' => true,
        ]);
        $assignment = $this->createAssignment($cleaner);

        $this->actingAs($user, 'cleaner')
            ->get(route('cleaner.tasks.show', $assignment))
            ->assertOk()
            ->assertSee('Lapor Kendala');

        $this->post(route('cleaner.tasks.issues.store', $assignment), [
            'issue_type' => 'pelanggan_tidak_di_lokasi',
            'description' => 'Pelanggan tidak berada di lokasi saat jadwal.',
            'evidence' => UploadedFile::fake()->createWithContent(
                'location.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l7sAAAAASUVORK5CYII=')
            ),
        ])->assertRedirect(route('cleaner.issues.index'));

        $issue = CleanerIssue::firstOrFail();
        $this->assertSame('pending', $issue->status);
        $this->assertDatabaseHas('cleaner_issue_updates', [
            'cleaner_issue_id' => $issue->id,
            'status' => 'pending',
        ]);
        Storage::disk('local')->assertExists($issue->evidence_path);
        $this->assertSame('dikonfirmasi', $assignment->order->fresh()->status);

        $this->actingAs($assignment->admin, 'admin')
            ->get(route('admin.cleaner-issues.index'))
            ->assertOk()
            ->assertSee('Pelanggan tidak berada di lokasi saat jadwal.');
        $this->patch(route('admin.cleaner-issues.update', $issue), [
            'status' => 'waiting_customer',
            'admin_response' => 'Admin sedang menghubungi pelanggan.',
        ])
            ->assertRedirect();

        $this->assertDatabaseHas('cleaner_issues', [
            'id' => $issue->id,
            'status' => 'waiting_customer',
            'admin_response' => 'Admin sedang menghubungi pelanggan.',
        ]);
        $this->assertDatabaseHas('cleaner_issue_updates', [
            'cleaner_issue_id' => $issue->id,
            'status' => 'waiting_customer',
        ]);
        $this->assertSame('dikonfirmasi', $assignment->order->fresh()->status);
    }

    public function test_cleaner_cannot_view_another_cleaners_issue_evidence(): void
    {
        Storage::fake('local');
        [$firstUser, $firstCleaner] = $this->createCleanerForIssueTest();
        [, $secondCleaner] = $this->createCleanerForIssueTest();
        $assignment = $this->createAssignment($secondCleaner);
        $issue = CleanerIssue::create([
            'assignment_id' => $assignment->id,
            'cleaner_id' => $secondCleaner->id,
            'issue_type' => 'lainnya',
            'description' => 'Private issue report.',
            'evidence_path' => 'cleaner-issues/private/evidence.jpg',
        ]);
        Storage::disk('local')->put($issue->evidence_path, 'private');

        $this->actingAs($firstUser, 'cleaner')
            ->get(route('cleaner.issues.evidence', $issue))
            ->assertNotFound();
        $this->assertNotSame($firstCleaner->id, $issue->cleaner_id);
    }

    public function test_admin_can_reschedule_and_reassign_from_an_issue_with_assignment_history(): void
    {
        $cleaner = $this->createCleanerForIssueTest()[1];
        $assignment = $this->createAssignment($cleaner);
        $issue = CleanerIssue::create([
            'assignment_id' => $assignment->id,
            'cleaner_id' => $cleaner->id,
            'issue_type' => 'pelanggan_tidak_di_lokasi',
            'description' => 'Pelanggan tidak berada di lokasi.',
        ]);
        $replacement = $this->createCleanerForIssueTest()[1];
        $newDate = now()->addDays(3)->toDateString();

        $this->actingAs($assignment->admin, 'admin')
            ->patch(route('admin.cleaner-issues.update', $issue), [
                'status' => 'rescheduled',
                'admin_response' => 'Jadwal diubah dan Cleaner pengganti ditugaskan.',
                'replacement_cleaner_id' => $replacement->id,
                'booking_date' => $newDate,
                'booking_time' => '14:30',
            ])
            ->assertRedirect();

        $this->assertSame('dibatalkan', $assignment->fresh()->status);
        $this->assertDatabaseHas('cleaner_assignments', [
            'order_id' => $assignment->order_id,
            'cleaner_id' => $replacement->id,
            'status' => 'menunggu',
        ]);
        $this->assertSame('dikonfirmasi', $assignment->order->fresh()->status);
        $this->assertSame($newDate, $assignment->order->fresh()->booking_date->toDateString());
        $this->assertSame('rescheduled', $issue->fresh()->status);
        $this->assertSame(2, $assignment->order->cleanerAssignments()->count());
        $update = $issue->updates()->where('status', 'rescheduled')->firstOrFail();
        $this->assertSame($newDate, $update->metadata['schedule']['booking_date']['to']);
        $this->assertSame($replacement->id, $update->metadata['replacement_cleaner']['id']);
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

    private function createCleanerForIssueTest(): array
    {
        $user = User::factory()->create(['role' => 'cleaner']);
        $cleaner = Cleaner::create([
            'user_id' => $user->id,
            'name' => 'Issue Test Cleaner',
            'phone' => '0800000000',
            'is_active' => true,
        ]);

        return [$user, $cleaner];
    }
}
