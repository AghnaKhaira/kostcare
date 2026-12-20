<?php

namespace Tests\Feature;

use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingTimeWindowTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_dropdown_lists_hours_from_six_to_nineteen(): void
    {
        $service = $this->createService();

        $form = $this->get(route('orders.create', $service))
            ->assertOk()
            ->assertSee('<select id="booking_time" name="booking_time"', false);

        foreach (range(6, 19) as $hour) {
            $form->assertSee('value="'.sprintf('%02d:00', $hour).'"', false);
        }

        $form->assertDontSee('value="05:00"', false)
            ->assertDontSee('value="20:00"', false);
    }

    public function test_booking_time_accepts_times_inside_the_window_and_rejects_outside(): void
    {
        $service = $this->createService();
        $input = [
            'service_id' => $service->id,
            'customer_name' => 'Test Customer',
            'customer_phone' => '081234567890',
            'customer_address' => 'Test address',
            'booking_date' => today()->addDay()->toDateString(),
        ];

        foreach (['06:00', '09:30', '19:00'] as $allowedTime) {
            $this->post(route('orders.store'), $input + ['booking_time' => $allowedTime])
                ->assertRedirect();
        }

        foreach (['05:59', '19:01'] as $disallowedTime) {
            $this->post(route('orders.store'), $input + ['booking_time' => $disallowedTime])
                ->assertSessionHasErrors('booking_time');
        }

        $this->assertDatabaseCount('orders', 3);
    }

    private function createService(): Service
    {
        return Service::create([
            'name' => 'Test Service',
            'description' => 'A service for the booking time test.',
            'price' => 10000,
            'is_active' => true,
        ]);
    }
}
