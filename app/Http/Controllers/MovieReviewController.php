<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use Illuminate\Http\Request;

class MovieReviewController extends Controller
{
    public function store(Request $request, Movie $movie)
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1500'],
        ]);

        $hasWatched = $request->user()->bookings()
            ->where('status', 'confirmed')
            ->whereHas('showtime', fn ($query) => $query->where('movie_id', $movie->id))
            ->exists();

        if (! $hasWatched) {
            return back()->with('error', 'You can review this movie after a confirmed booking.');
        }

        $movie->reviews()->updateOrCreate(
            ['user_id' => $request->user()->id],
            ['rating' => $data['rating'], 'comment' => $data['comment'] ?? null]
        );

        return back()->with('success', 'Thank you! Your review has been saved.');
    }
}
