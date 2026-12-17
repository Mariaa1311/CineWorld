<?php

namespace Tests\Feature;

use App\Models\Hall;
use App\Models\Movie;
use App\Models\Showtime;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CineWorldShowtimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_cannot_schedule_overlapping_movies_in_same_hall(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $movieA = Movie::query()->create(['title' => 'Movie A', 'genre' => 'Drama', 'duration_minutes' => 120]);
        $movieB = Movie::query()->create(['title' => 'Movie B', 'genre' => 'Action', 'duration_minutes' => 100]);
        $hall = Hall::query()->create(['name' => 'Hall 1', 'seat_rows' => 5, 'seats_per_row' => 10]);
        Showtime::query()->create([
            'movie_id' => $movieA->id,
            'hall_id' => $hall->id,
            'starts_at' => now()->addHours(2),
            'price' => 8,
        ]);

        $this->actingAs($admin)
            ->from(route('admin.showtimes.create'))
            ->post(route('admin.showtimes.store'), [
                'movie_id' => $movieB->id,
                'hall_id' => $hall->id,
                'starts_at' => now()->addHours(3)->format('Y-m-d H:i:s'),
                'price' => 9,
            ])
            ->assertRedirect(route('admin.showtimes.create'))
            ->assertSessionHasErrors('starts_at');

        $this->assertDatabaseCount('showtimes', 1);
    }

    public function test_admin_can_schedule_same_time_in_a_different_hall(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $movie = Movie::query()->create(['title' => 'Movie A', 'genre' => 'Drama', 'duration_minutes' => 120]);
        $hallA = Hall::query()->create(['name' => 'Hall 1', 'seat_rows' => 5, 'seats_per_row' => 10]);
        $hallB = Hall::query()->create(['name' => 'Hall 2', 'seat_rows' => 5, 'seats_per_row' => 10]);
        Showtime::query()->create([
            'movie_id' => $movie->id,
            'hall_id' => $hallA->id,
            'starts_at' => now()->addHours(3),
            'price' => 8,
        ]);

        $this->actingAs($admin)->post(route('admin.showtimes.store'), [
            'movie_id' => $movie->id,
            'hall_id' => $hallB->id,
            'starts_at' => now()->addHours(3)->format('Y-m-d H:i:s'),
            'price' => 8,
        ])->assertRedirect(route('admin.showtimes.index'));

        $this->assertDatabaseCount('showtimes', 2);
    }
}
