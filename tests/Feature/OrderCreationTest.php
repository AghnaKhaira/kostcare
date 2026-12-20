<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_order_uses_erd_customer_columns(): void
    {
        $service = Service::create([
            'name' => 'Test Service',
            'description' => 'A service for the order flow test.',
            'price' => 10000,
            'is_active' => true,
        ]);

        $response = $this->post(route('orders.store'), [
            'service_id' => $service->id,
            'customer_name' => 'Test Customer',
            'customer_phone' => '081234567890',
            'customer_address' => 'Test address',
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '09:30',
        ]);

        $response->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame('Test Customer', $order->mahasiswa_name);
        $this->assertSame('081234567890', $order->mahasiswa_phone);
        $this->assertSame('Test address', $order->mahasiswa_address);
        $this->assertSame('09:30', substr((string) $order->booking_time, 0, 5));
        $this->assertNull($order->user_id);
        $this->assertSame(10000, $order->service_price_snapshot);
        $this->assertSame(60, $order->cleaner_percentage_snapshot);
        $this->assertSame(40, $order->company_percentage_snapshot);
    }
}
