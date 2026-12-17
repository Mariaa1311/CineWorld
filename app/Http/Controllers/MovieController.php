<?php

namespace App\Http\Controllers;

use App\Models\Movie;
use Illuminate\Http\Request;

class MovieController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'genre' => ['nullable', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'sort' => ['nullable', 'in:title,newest,upcoming'],
        ]);

        $movies = Movie::query()
            ->withCount(['showtimes as upcoming_count' => fn ($query) => $query->upcoming()])
            ->when($validated['q'] ?? null, fn ($query, $term) => $query->where('title', 'like', '%'.$term.'%'))
            ->when($validated['genre'] ?? null, fn ($query, $genre) => $query->where('genre', $genre))
            ->when($validated['year'] ?? null, fn ($query, $year) => $query->whereYear('release_date', $year))
            ->when(($validated['sort'] ?? 'title') === 'newest', fn ($query) => $query->orderByDesc('release_date'))
            ->when(($validated['sort'] ?? 'title') === 'upcoming', fn ($query) => $query->orderByDesc('upcoming_count'))
            ->when(($validated['sort'] ?? 'title') === 'title', fn ($query) => $query->orderBy('title'))
            ->paginate(12)
            ->withQueryString();

        $genres = Movie::query()->whereNotNull('genre')->distinct()->orderBy('genre')->pluck('genre');
        $years = Movie::query()->whereNotNull('release_date')->selectRaw('YEAR(release_date) as year')->distinct()->orderByDesc('year')->pluck('year');

        return view('movies.index', compact('movies', 'genres', 'years'));
    }

    public function show(Movie $movie)
    {
        $showtimes = $movie->showtimes()
            ->with('hall')
            ->withCount('seats')
            ->upcoming()
            ->orderBy('starts_at')
            ->get()
            ->groupBy(fn ($showtime) => $showtime->starts_at->format('Y-m-d'));

        $reviews = $movie->reviews()->with('user')->latest()->paginate(8);
        $averageRating = round((float) $movie->reviews()->avg('rating'), 1);
        $canReview = auth()->check() && auth()->user()->bookings()
            ->where('status', 'confirmed')
            ->whereHas('showtime', fn ($query) => $query->where('movie_id', $movie->id))
            ->exists();
        $myReview = auth()->check() ? $movie->reviews()->where('user_id', auth()->id())->first() : null;

        return view('movies.show', compact('movie', 'showtimes', 'reviews', 'averageRating', 'canReview', 'myReview'));
    }
}
