<?php

namespace Database\Seeders;

use App\Models\Hall;
use App\Models\Movie;
use App\Models\Showtime;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Demo accounts (password for both: "password")
        User::forceCreate([
            'name' => 'Admin',
            'email' => 'admin@cineworld.test',
            'password' => 'password',
            'is_admin' => true,
        ]);
        User::create([
            'name' => 'Demo User',
            'email' => 'user@cineworld.test',
            'password' => 'password',
        ]);

        $halls = collect([
            ['name' => 'Hall 1', 'seat_rows' => 8, 'seats_per_row' => 12],
            ['name' => 'Hall 2 (Premium)', 'seat_rows' => 6, 'seats_per_row' => 10],
            ['name' => 'Hall 3', 'seat_rows' => 10, 'seats_per_row' => 14],
        ])->map(fn ($hall) => Hall::create($hall))->values();

        $prices = [8.00, 12.00, 10.00];

        $movies = collect([
            ['title' => 'Midnight Harbor', 'genre' => 'Thriller', 'duration_minutes' => 118, 'rating' => 'PG-13',
                'description' => 'A night-shift dock worker uncovers a smuggling ring and has until sunrise to get the evidence to the authorities.'],
            ['title' => 'The Last Lighthouse', 'genre' => 'Drama', 'duration_minutes' => 132, 'rating' => 'PG',
                'description' => 'Three generations of a family gather to decide the fate of the lighthouse that shaped their lives.'],
            ['title' => 'Starlight Run', 'genre' => 'Sci-Fi', 'duration_minutes' => 124, 'rating' => 'PG-13',
                'description' => 'A courier pilot takes one last cargo job across the asteroid belt and discovers what she is really carrying.'],
            ['title' => 'Laugh Track', 'genre' => 'Comedy', 'duration_minutes' => 101, 'rating' => 'PG-13',
                'description' => 'Five struggling comedians share one tour van, one microphone and absolutely no plan.'],
            ['title' => 'Paper Kingdoms', 'genre' => 'Animation', 'duration_minutes' => 96, 'rating' => 'G',
                'description' => 'A girl folds a city out of paper, and the city folds back with adventures of its own.'],
            ['title' => 'Echoes of Rain', 'genre' => 'Romance', 'duration_minutes' => 109, 'rating' => 'PG',
                'description' => 'Two strangers keep meeting at the same bus stop every time it rains.'],
        ])->map(fn ($movie) => Movie::create($movie + ['release_date' => now()->subWeeks(2)->toDateString()]))->values();

        // Two showings per movie per day for the next 7 days, spread over the halls.
        $slots = ['13:30', '16:00', '18:30', '21:00'];

        foreach ($movies as $i => $movie) {
            for ($day = 0; $day < 7; $day++) {
                foreach ([0, 2] as $offset) {
                    [$hour, $minute] = explode(':', $slots[($i + $day + $offset) % 4]);
                    $hallIndex = ($i + $day) % 3;

                    Showtime::create([
                        'movie_id' => $movie->id,
                        'hall_id' => $halls[$hallIndex]->id,
                        'starts_at' => now()->startOfDay()->addDays($day)->setTime((int) $hour, (int) $minute),
                        'price' => $prices[$hallIndex],
                    ]);
                }
            }
        }
    }
}
