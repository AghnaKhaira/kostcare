<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Cleaner;
use App\Models\CleanerAssignment;
use App\Models\Order;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_order_gets_a_secret_management_link_and_can_update_or_cancel_only_with_it(): void
    {
        $service = $this->createService();
        $response = $this->post(route('orders.store'), $this->orderData($service));
        $response->assertRedirect();

        parse_str((string) parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        $token = $query['access'] ?? null;
        $this->assertIsString($token);

        $order = Order::query()->sole();
        $this->assertSame(hash('sha256', $token), $order->guest_access_token_hash);
        $this->get(route('orders.success', $order))->assertNotFound();
        $this->get(route('orders.success', $order).'?access='.urlencode($token))
            ->assertOk()
            ->assertSee('Batalkan pesanan')
            ->assertSee(route('orders.guest.cancel', $token), false);
        $this->get(route('orders.guest.manage', $token))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Menunggu verifikasi');

        $updated = $this->orderData($service);
        $updated['customer_name'] = 'Nama diperbarui';
        $updated['notes'] = 'Catatan diperbarui';
        $this->patch(route('orders.guest.update', $token), $updated)->assertRedirect();
        $this->assertSame('Nama diperbarui', $order->fresh()->mahasiswa_name);
        $this->assertSame('Catatan diperbarui', $order->fresh()->notes);

        $admin = $this->createAdmin();
        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.request-reschedule', $order))
            ->assertSessionHas('success');
        $this->assertSame('perlu_dijadwalkan_ulang', $order->fresh()->status);
        $this->get(route('orders.guest.manage', $token))
            ->assertOk()
            ->assertSee('Kirim jadwal baru')
            ->assertSee('<select name="booking_time"', false)
            ->assertSee('value="06:00"', false)
            ->assertSee('value="19:00"', false)
            ->assertDontSee('value="05:00"', false);

        $newBookingDate = today()->addDays(2)->toDateString();
        $this->patch(route('orders.guest.update', $token), [
            'booking_date' => $order->fresh()->booking_date->toDateString(),
            'booking_time' => substr((string) $order->fresh()->booking_time, 0, 5),
        ])->assertSessionHasErrors('booking_date');
        $this->assertSame('perlu_dijadwalkan_ulang', $order->fresh()->status);

        $this->patch(route('orders.guest.update', $token), [
            'booking_date' => $newBookingDate,
            'booking_time' => '05:00',
        ])->assertSessionHasErrors('booking_time');
        $this->assertSame('perlu_dijadwalkan_ulang', $order->fresh()->status);

        $this->patch(route('orders.guest.update', $token), [
            'booking_date' => $newBookingDate,
            'booking_time' => '11:00',
        ])->assertSessionHas('success');
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame($newBookingDate, $order->fresh()->booking_date->toDateString());

        $this->delete(route('orders.guest.cancel', $token))->assertRedirect();
        $this->assertSame('dibatalkan', $order->fresh()->status);
        $this->get(route('orders.guest.manage', $token))
            ->assertOk()
            ->assertSee('Kirim jadwal baru');
        $this->patch(route('orders.guest.update', $token), [
            'booking_date' => today()->addDays(3)->toDateString(),
            'booking_time' => '12:00',
        ])->assertSessionHas('success');
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(today()->addDays(3)->toDateString(), $order->fresh()->booking_date->toDateString());
    }

    public function test_customer_can_reschedule_and_admin_must_verify_the_updated_order(): void
    {
        $admin = $this->createAdmin();
        $owner = User::factory()->create(['role' => 'customer']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);
        $cleanerUser = User::factory()->create(['role' => 'cleaner']);
        $cleaner = Cleaner::create([
            'user_id' => $cleanerUser->id,
            'name' => 'Busy Cleaner',
            'phone' => '08123456789',
            'is_active' => true,
        ]);
        $service = $this->createService();
        $blockingOrder = $this->createOrder($service, $otherCustomer, 'dikonfirmasi');
        CleanerAssignment::create([
            'order_id' => $blockingOrder->id,
            'cleaner_id' => $cleaner->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'status' => 'menunggu',
        ]);
        $order = $this->createOrder($service, $owner, 'dikonfirmasi');

        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.request-reschedule', $order))
            ->assertSessionHas('success');
        $this->assertSame('perlu_dijadwalkan_ulang', $order->fresh()->status);

        $newBookingDate = today()->addDays(2)->toDateString();
        $this->actingAs($owner, 'web')
            ->patch(route('orders.update', $order), [
                'booking_date' => $newBookingDate,
                'booking_time' => '11:00',
            ])
            ->assertSessionHas('success');
        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame($newBookingDate, $order->fresh()->booking_date->toDateString());
        $this->assertSame('11:00', substr((string) $order->fresh()->booking_time, 0, 5));

        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.validate', $order))
            ->assertRedirect();
        $this->assertSame('dikonfirmasi', $order->fresh()->status);
    }

    public function test_customer_can_reschedule_an_order_cancelled_by_admin(): void
    {
        $admin = $this->createAdmin();
        $owner = User::factory()->create(['role' => 'customer']);
        $cleanerUser = User::factory()->create(['role' => 'cleaner']);
        $cleaner = Cleaner::create([
            'user_id' => $cleanerUser->id,
            'name' => 'Assigned Cleaner',
            'phone' => '08123456789',
            'is_active' => true,
        ]);
        $service = $this->createService();
        $order = $this->createOrder($service, $owner, 'dikonfirmasi');
        $assignment = CleanerAssignment::create([
            'order_id' => $order->id,
            'cleaner_id' => $cleaner->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'status' => 'menunggu',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.cancel', $order))
            ->assertSessionHas('success');
        $this->assertSame('dibatalkan', $order->fresh()->status);
        $this->assertSame('dibatalkan', $assignment->fresh()->status);

        $this->actingAs($owner, 'web')
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Atur jadwal ulang')
            ->assertSee('Detail pesanan')
            ->assertSee(route('orders.success', $order), false);

        $this->get(route('orders.success', $order))
            ->assertOk()
            ->assertSee('Detail Pesanan')
            ->assertSee('Pesanan Dibatalkan')
            ->assertDontSee('Bayar via QRIS')
            ->assertSee('Atur jadwal ulang');

        $this->actingAs($owner, 'web')
            ->get(route('orders.manage', $order))
            ->assertOk()
            ->assertSee('Kirim jadwal baru');

        $newBookingDate = today()->addDays(3)->toDateString();
        $this->patch(route('orders.update', $order), [
            'booking_date' => $newBookingDate,
            'booking_time' => '11:00',
        ])->assertSessionHas('success');

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame($newBookingDate, $order->fresh()->booking_date->toDateString());
        $this->assertSame(1, Order::query()->count());
    }

    public function test_customer_can_only_manage_owned_pending_orders(): void
    {
        $owner = User::factory()->create(['role' => 'customer']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);
        $service = $this->createService();
        $order = $this->createOrder($service, $owner);

        $this->actingAs($otherCustomer, 'web')
            ->get(route('orders.manage', $order))
            ->assertNotFound();
        $this->patch(route('orders.update', $order), $this->orderData($service))
            ->assertNotFound();

        $this->actingAs($owner, 'web')
            ->get(route('orders.manage', $order))
            ->assertOk()
            ->assertSee('Simpan perubahan');
        $this->get(route('orders.success', $order))
            ->assertOk()
            ->assertSee('Batalkan pesanan')
            ->assertSee(route('orders.cancel', $order), false);
        $this->patch(route('orders.update', $order), $this->orderData($service))
            ->assertRedirect();
        $this->delete(route('orders.cancel', $order))->assertRedirect();
        $this->assertSame('dibatalkan', $order->fresh()->status);
        $this->get(route('orders.success', $order))
            ->assertOk()
            ->assertSee('Pesanan Dibatalkan')
            ->assertDontSee('Bayar via QRIS')
            ->assertSee('Atur jadwal ulang');
    }

    public function test_customer_cannot_edit_or_cancel_verified_or_assigned_orders(): void
    {
        $owner = User::factory()->create(['role' => 'customer']);
        $service = $this->createService();
        $order = $this->createOrder($service, $owner, 'dikonfirmasi');

        $this->actingAs($owner, 'web')
            ->get(route('orders.success', $order))
            ->assertOk()
            ->assertDontSee('Batalkan pesanan');

        $this->actingAs($owner, 'web')
            ->patch(route('orders.update', $order), $this->orderData($service))
            ->assertSessionHasErrors('order');
        $this->delete(route('orders.cancel', $order))
            ->assertSessionHasErrors('order');

        $this->assertSame('dikonfirmasi', $order->fresh()->status);
    }

    public function test_customer_and_admin_can_view_task_photos_but_other_customers_cannot(): void
    {
        Storage::fake('local');
        $admin = Admin::create([
            'name' => 'Admin',
            'email' => Str::uuid().'@example.test',
            'password' => Hash::make(Str::random(24)),
        ]);
        $owner = User::factory()->create(['role' => 'customer']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);
        $cleanerUser = User::factory()->create(['role' => 'cleaner']);
        $cleaner = Cleaner::create([
            'user_id' => $cleanerUser->id,
            'name' => 'Cleaner',
            'phone' => '08123456789',
            'is_active' => true,
        ]);
        $service = $this->createService();
        $order = $this->createOrder($service, $owner, 'dikerjakan');
        $assignment = CleanerAssignment::create([
            'order_id' => $order->id,
            'cleaner_id' => $cleaner->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'status' => 'dikerjakan',
        ]);
        $path = UploadedFile::fake()->create('before.jpg', 1, 'image/jpeg')->store('cleaner-tasks/'.$assignment->id, 'local');
        $photo = $assignment->photos()->create([
            'photo_type' => 'before',
            'file_path' => $path,
            'uploaded_at' => now(),
        ]);
        $afterPath = UploadedFile::fake()->create('after.jpg', 1, 'image/jpeg')->store('cleaner-tasks/'.$assignment->id, 'local');
        $afterPhoto = $assignment->photos()->create([
            'photo_type' => 'after',
            'file_path' => $afterPath,
            'uploaded_at' => now(),
        ]);

        $this->actingAs($owner, 'web')
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Foto pekerjaan')
            ->assertSee('Sebelum')
            ->assertSee('Sesudah')
            ->assertSee(route('orders.photos.show', [$order, $assignment, $photo]), false)
            ->assertSee(route('orders.photos.show', [$order, $assignment, $afterPhoto]), false);

        $this->actingAs($owner, 'web')
            ->get(route('orders.photos.show', [$order, $assignment, $photo]))
            ->assertOk();
        $this->actingAs($otherCustomer, 'web')
            ->get(route('orders.photos.show', [$order, $assignment, $photo]))
            ->assertNotFound();
        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.photos.show', [$order, $assignment, $photo]))
            ->assertOk();
    }

    private function createService(): Service
    {
        return Service::create([
            'name' => 'Test Service',
            'description' => 'Test description',
            'price' => 10000,
            'is_active' => true,
        ]);
    }

    private function createAdmin(): Admin
    {
        return Admin::create([
            'name' => 'Admin',
            'email' => Str::uuid().'@example.test',
            'password' => Hash::make(Str::random(24)),
        ]);
    }

    private function createOrder(Service $service, User $owner, string $status = 'pending'): Order
    {
        return Order::create([
            'order_number' => 'KC-LIFECYCLE-'.Str::uuid(),
            'service_id' => $service->id,
            'user_id' => $owner->id,
            'mahasiswa_name' => 'Customer',
            'mahasiswa_phone' => '08123456789',
            'mahasiswa_address' => 'Test address',
            'booking_date' => today()->addDay()->toDateString(),
            'booking_time' => '09:30:00',
            'status' => $status,
        ]);
    }

    private function orderData(Service $service): array
    {
        return [
            'service_id' => $service->id,
            'customer_name' => 'Customer',
            'customer_phone' => '08123456789',
            'customer_address' => 'Test address',
            'booking_date' => today()->addDay()->toDateString(),
            'booking_time' => '09:00',
            'notes' => 'Test note',
        ];
    }
}
