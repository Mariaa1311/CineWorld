<?php

namespace Tests\Feature;

use App\Models\Hall;
use App\Models\Movie;
use App\Models\Showtime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CineWorldBookingTest extends TestCase
{
    use RefreshDatabase;

    private function cinema(): array
    {
        $movie = Movie::query()->create([
            'title' => 'Test Movie',
            'genre' => 'Drama',
            'duration_minutes' => 120,
        ]);
        $hall = Hall::query()->create([
            'name' => 'Hall A',
            'seat_rows' => 5,
            'seats_per_row' => 10,
        ]);
        $showtime = Showtime::query()->create([
            'movie_id' => $movie->id,
            'hall_id' => $hall->id,
            'starts_at' => now()->addHours(3),
            'price' => 8.50,
        ]);

        return [$movie, $hall, $showtime];
    }

    public function test_customer_can_book_available_seat_and_receive_ticket(): void
    {
        [, , $showtime] = $this->cinema();
        $customer = User::factory()->create();

        $response = $this->actingAs($customer)->post(route('bookings.store', $showtime), [
            'seats' => ['A1', 'A2'],
        ]);

        $booking = $customer->bookings()->firstOrFail();
        $response->assertRedirect(route('payments.show', $booking));
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'pending_payment',
            'total_price' => 17.00,
        ]);
        $this->assertDatabaseCount('booking_seats', 2);

        $this->actingAs($customer)->post(route('payments.process', $booking), ['payment_method' => 'aba_pay'])
            ->assertRedirect(route('bookings.show', $booking));
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'confirmed']);
    }

    public function test_a_seat_cannot_be_booked_twice(): void
    {
        [, , $showtime] = $this->cinema();
        $firstCustomer = User::factory()->create();
        $secondCustomer = User::factory()->create();

        $this->actingAs($firstCustomer)->post(route('bookings.store', $showtime), ['seats' => ['B4']]);
        $response = $this->actingAs($secondCustomer)->from(route('bookings.create', $showtime))
            ->post(route('bookings.store', $showtime), ['seats' => ['B4']]);

        $response->assertSessionHasErrors('seats');
        $this->assertDatabaseCount('bookings', 1);
        $this->assertDatabaseCount('booking_seats', 1);
    }

    public function test_customer_cannot_view_another_customers_ticket(): void
    {
        [, , $showtime] = $this->cinema();
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();

        $this->actingAs($owner)->post(route('bookings.store', $showtime), ['seats' => ['C2']]);
        $booking = $owner->bookings()->firstOrFail();

        $this->actingAs($otherCustomer)->get(route('bookings.show', $booking))->assertForbidden();
    }

    public function test_customer_cannot_open_admin_dashboard(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();
    }
}
