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
            'booking_time' => '09:00',
        ]);

        $response->assertRedirect();

        $order = Order::query()->firstOrFail();
        parse_str((string) parse_url($response->headers->get('Location'), PHP_URL_QUERY), $query);
        $accessToken = $query['access'] ?? null;
        $this->assertIsString($accessToken);
        $this->assertSame('Test Customer', $order->mahasiswa_name);
        $this->assertSame('081234567890', $order->mahasiswa_phone);
        $this->assertSame('Test address', $order->mahasiswa_address);
        $this->assertSame('09:00', substr((string) $order->booking_time, 0, 5));
        $this->assertNull($order->user_id);
        $this->assertSame(10000, $order->service_price_snapshot);
        $this->assertSame(60, $order->cleaner_percentage_snapshot);
        $this->assertSame(40, $order->company_percentage_snapshot);

        $this->get(route('orders.success', $order).'?access='.urlencode($accessToken))
            ->assertOk()
            ->assertSee('Bayar via QRIS')
            ->assertSee('Rp 10.000')
            ->assertSee('qris-merchant.png');
    }

    public function test_booking_time_must_be_between_six_am_and_seven_pm(): void
    {
        $service = Service::create([
            'name' => 'Test Service',
            'description' => 'A service for the order flow test.',
            'price' => 10000,
            'is_active' => true,
        ]);

        $form = $this->get(route('orders.create', $service->id))
            ->assertOk()
            ->assertSee('<select id="booking_time" name="booking_time"', false);

        foreach (range(6, 19) as $hour) {
            $form->assertSee('value="'.sprintf('%02d:00', $hour).'"', false);
        }

        $form->assertDontSee('value="05:00"', false)
            ->assertDontSee('value="20:00"', false);

        $baseInput = [
            'service_id' => $service->id,
            'customer_name' => 'Test Customer',
            'customer_phone' => '081234567890',
            'customer_address' => 'Test address',
            'booking_date' => now()->addDay()->toDateString(),
        ];

        foreach (['06:00', '19:00'] as $allowedTime) {
            $this->post(route('orders.store'), $baseInput + ['booking_time' => $allowedTime])
                ->assertRedirect();
        }

        foreach (['05:59', '19:01'] as $disallowedTime) {
            $this->post(route('orders.store'), $baseInput + ['booking_time' => $disallowedTime])
                ->assertSessionHasErrors('booking_time');
        }

        $this->assertDatabaseCount('orders', 2);
    }

    public function test_free_order_does_not_show_qris_payment(): void
    {
        $service = Service::create([
            'name' => 'Free Service',
            'description' => 'A service redeemed with points.',
            'price' => 10000,
            'is_active' => true,
        ]);

        $accessToken = 'free-order-token';
        $order = Order::create([
            'order_number' => 'KC-FREE-0001',
            'service_id' => $service->id,
            'guest_access_token_hash' => hash('sha256', $accessToken),
            'mahasiswa_name' => 'Test Customer',
            'mahasiswa_phone' => '081234567890',
            'mahasiswa_address' => 'Test address',
            'booking_date' => now()->addDay()->toDateString(),
            'booking_time' => '09:30',
            'status' => 'pending',
            'is_free' => true,
            'service_price_snapshot' => 10000,
        ]);

        $this->get(route('orders.success', $order).'?access='.$accessToken)
            ->assertOk()
            ->assertSee('Tidak perlu pembayaran')
            ->assertDontSee('Bayar via QRIS')
            ->assertDontSee('qris-merchant.png');
    }
}
