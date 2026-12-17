<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Movie;
use Illuminate\Http\Request;

class MovieController extends Controller
{
    public function index()
    {
        $movies = Movie::withCount('showtimes')->orderBy('title')->paginate(15);

        return view('admin.movies.index', compact('movies'));
    }

    public function create()
    {
        return view('admin.movies.create', ['movie' => new Movie]);
    }

    public function store(Request $request)
    {
        Movie::create($this->validated($request));

        return redirect()->route('admin.movies.index')->with('success', 'Movie added.');
    }

    public function edit(Movie $movie)
    {
        return view('admin.movies.edit', compact('movie'));
    }

    public function update(Request $request, Movie $movie)
    {
        $movie->update($this->validated($request));

        return redirect()->route('admin.movies.index')->with('success', 'Movie updated.');
    }

    public function destroy(Movie $movie)
    {
        if ($movie->showtimes()->whereHas('bookings')->exists()) {
            return back()->with('error', 'This movie has bookings, so it cannot be deleted.');
        }

        $movie->delete();

        return redirect()->route('admin.movies.index')->with('success', 'Movie deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'genre' => ['required', 'string', 'max:100'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'rating' => ['nullable', 'string', 'max:10'],
            'release_date' => ['nullable', 'date'],
            'poster_url' => ['nullable', 'url', 'max:255'],
            'trailer_url' => ['nullable', 'url', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
