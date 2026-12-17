<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Hall;
use App\Models\Movie;
use App\Models\Payment;
use App\Models\Showtime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CineWorldPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function pendingBooking(User $customer): Booking
    {
        $movie = Movie::query()->create(['title' => 'Payment Test Movie', 'genre' => 'Drama', 'duration_minutes' => 110]);
        $hall = Hall::query()->create(['name' => 'Payment Hall', 'seat_rows' => 5, 'seats_per_row' => 10]);
        $showtime = Showtime::query()->create([
            'movie_id' => $movie->id,
            'hall_id' => $hall->id,
            'starts_at' => now()->addHours(4),
            'price' => 8.50,
        ]);

        $booking = Booking::query()->create([
            'user_id' => $customer->id,
            'showtime_id' => $showtime->id,
            'reference' => 'PAYTEST1234',
            'total_price' => 17.00,
            'status' => 'pending_payment',
            'expires_at' => now()->addMinutes(10),
        ]);
        $booking->seats()->createMany([
            ['showtime_id' => $showtime->id, 'seat' => 'A1'],
            ['showtime_id' => $showtime->id, 'seat' => 'A2'],
        ]);

        return $booking;
    }

    public function test_successful_demo_payment_creates_one_payment_and_confirms_booking(): void
    {
        $customer = User::factory()->create();
        $booking = $this->pendingBooking($customer);

        $this->actingAs($customer)
            ->post(route('payments.process', $booking), ['payment_method' => 'aba_pay'])
            ->assertRedirect(route('bookings.show', $booking))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => 'confirmed',
            'expires_at' => null,
        ]);
        $this->assertDatabaseHas('payments', [
            'booking_id' => $booking->id,
            'payment_method' => 'aba_pay',
            'amount' => '17.00',
            'status' => 'successful',
        ]);
        $this->assertSame(1, Payment::query()->where('booking_id', $booking->id)->count());
        $this->assertNotNull(Payment::query()->where('booking_id', $booking->id)->value('paid_at'));
    }

    public function test_repeating_payment_request_does_not_create_a_second_payment(): void
    {
        $customer = User::factory()->create();
        $booking = $this->pendingBooking($customer);

        $this->actingAs($customer)->post(route('payments.process', $booking), ['payment_method' => 'wing'])
            ->assertRedirect(route('bookings.show', $booking));
        $this->actingAs($customer)->post(route('payments.process', $booking), ['payment_method' => 'wing'])
            ->assertRedirect(route('bookings.index'));

        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'confirmed']);
    }

    public function test_expired_booking_cannot_be_paid_and_does_not_create_payment(): void
    {
        $customer = User::factory()->create();
        $booking = $this->pendingBooking($customer);
        $booking->update(['expires_at' => now()->subMinute()]);

        $this->actingAs($customer)->post(route('payments.process', $booking), ['payment_method' => 'card'])
            ->assertRedirect(route('bookings.index'));

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'expired']);
        $this->assertDatabaseCount('payments', 0);
    }

    public function test_customer_cannot_pay_another_customers_booking(): void
    {
        $owner = User::factory()->create();
        $otherCustomer = User::factory()->create();
        $booking = $this->pendingBooking($owner);

        $this->actingAs($otherCustomer)
            ->post(route('payments.process', $booking), ['payment_method' => 'card'])
            ->assertForbidden();

        $this->assertDatabaseCount('payments', 0);
    }
}
