<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Cleaner;
use App\Models\CleanerAssignment;
use App\Models\Order;
use App\Models\Review;
use App\Models\Service;
use App\Models\TaskPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_rate_a_completed_order_once(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $order = $this->createOrder($customer);

        $this->actingAs($customer)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee(route('orders.reviews.store', $order), false)
            ->assertSee('Beri rating pesanan');

        $this->post(route('orders.reviews.store', $order), ['rating' => 6])
            ->assertSessionHasErrors('rating');
        $this->assertDatabaseCount('reviews', 0);

        $this->post(route('orders.reviews.store', $order), [
            'rating' => 5,
            'comment' => 'Hasilnya bersih dan rapi.',
        ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $review = Review::query()->sole();
        $this->assertSame($order->id, $review->order_id);
        $this->assertSame($customer->id, $review->user_id);
        $this->assertSame($order->service_id, $review->service_id);
        $this->assertSame(5, $review->rating);

        $this->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('★★★★★')
            ->assertSee('Hasilnya bersih dan rapi.')
            ->assertDontSee('Kirim rating');

        $this->post(route('orders.reviews.store', $order), [
            'rating' => 4,
        ])->assertSessionHasErrors('rating');

        $this->assertSame(1, Review::query()->count());
    }

    public function test_customer_cannot_rate_an_incomplete_or_another_customers_order(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $otherCustomer = User::factory()->create(['role' => 'customer']);
        $incompleteOrder = $this->createOrder($customer, 'dikerjakan');
        $otherOrder = $this->createOrder($otherCustomer);

        $this->actingAs($customer)
            ->post(route('orders.reviews.store', $incompleteOrder), ['rating' => 5])
            ->assertNotFound();

        $this->post(route('orders.reviews.store', $otherOrder), ['rating' => 5])
            ->assertNotFound();

        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_admin_dashboard_shows_customer_rating_and_cleaner_photos(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $customer = User::factory()->create(['role' => 'customer']);
        $order = $this->createOrder($customer);
        $assignment = $this->createAssignment($order, $admin);
        $photoPath = "cleaner-tasks/{$assignment->id}/after.jpg";
        Storage::disk('local')->put($photoPath, 'photo-content');
        $photo = TaskPhoto::create([
            'assignment_id' => $assignment->id,
            'photo_type' => 'after',
            'file_path' => $photoPath,
            'uploaded_at' => now(),
        ]);
        $order->review()->create([
            'user_id' => $customer->id,
            'service_id' => $order->service_id,
            'rating' => 4,
            'comment' => 'Pekerjaan bagus.',
        ]);

        $photoUrl = route('admin.orders.photos.show', [$order, $assignment, $photo]);

        $this->actingAs($admin, 'admin')
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Rating Customer')
            ->assertSee('★★★★')
            ->assertSee('Pekerjaan bagus.')
            ->assertSee('Foto dari Cleaner')
            ->assertSee('Sesudah')
            ->assertSee($photoUrl, false);

        $this->get($photoUrl)->assertOk();
    }

    public function test_admin_photo_route_requires_admin_and_photo_belonging_to_order(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $customer = User::factory()->create(['role' => 'customer']);
        $order = $this->createOrder($customer, 'dikerjakan');
        $otherOrder = $this->createOrder($customer, 'dikerjakan');
        $assignment = $this->createAssignment($otherOrder, $admin);
        $photoPath = "cleaner-tasks/{$assignment->id}/after.jpg";
        Storage::disk('local')->put($photoPath, 'photo-content');
        $photo = TaskPhoto::create([
            'assignment_id' => $assignment->id,
            'photo_type' => 'after',
            'file_path' => $photoPath,
            'uploaded_at' => now(),
        ]);
        $photoUrl = route('admin.orders.photos.show', [$order, $assignment, $photo]);

        $this->actingAs($customer)
            ->get($photoUrl)
            ->assertRedirect('/login');

        $this->actingAs($admin, 'admin')
            ->get($photoUrl)
            ->assertNotFound();
    }

    private function createOrder(User $customer, string $status = 'selesai'): Order
    {
        $service = Service::create([
            'name' => 'Test Service',
            'description' => 'A service for the review flow test.',
            'price' => 10000,
            'is_active' => true,
        ]);

        return Order::create([
            'order_number' => 'KC-REVIEW-'.Str::uuid(),
            'service_id' => $service->id,
            'user_id' => $customer->id,
            'mahasiswa_name' => $customer->name,
            'mahasiswa_phone' => '08123456789',
            'mahasiswa_address' => 'Test address',
            'booking_date' => today()->toDateString(),
            'booking_time' => '12:00:00',
            'status' => $status,
        ]);
    }

    private function createAssignment(Order $order, Admin $admin): CleanerAssignment
    {
        $cleanerUser = User::factory()->create(['role' => 'cleaner']);
        $cleaner = Cleaner::create([
            'user_id' => $cleanerUser->id,
            'name' => 'Test Cleaner',
            'phone' => '0800000000',
            'is_active' => true,
        ]);

        return CleanerAssignment::create([
            'order_id' => $order->id,
            'cleaner_id' => $cleaner->id,
            'assigned_by' => $admin->id,
            'assigned_at' => now(),
            'status' => 'selesai',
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
}
