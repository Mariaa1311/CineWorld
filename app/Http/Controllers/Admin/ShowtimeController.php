<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Hall;
use App\Models\Movie;
use App\Models\Showtime;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShowtimeController extends Controller
{
    private const CLEANING_BUFFER_MINUTES = 15;

    public function index()
    {
        $showtimes = Showtime::with(['movie', 'hall'])
            ->withCount(['seats', 'bookings'])
            ->upcoming()
            ->orderBy('starts_at')
            ->paginate(20);

        return view('admin.showtimes.index', compact('showtimes'));
    }

    public function create()
    {
        return view('admin.showtimes.create', [
            'movies' => Movie::orderBy('title')->get(),
            'halls' => Hall::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'movie_id' => ['required', 'integer', 'exists:movies,id'],
            'hall_id' => ['required', 'integer', 'exists:halls,id'],
            'starts_at' => ['required', 'date', 'after:now'],
            'price' => ['required', 'numeric', 'min:0', 'max:999'],
        ]);

        $startsAt = Carbon::parse($data['starts_at']);

        $hasConflict = DB::transaction(function () use ($data, $startsAt) {
            // Serializes schedule creation for this hall, preventing two admins
            // from creating overlapping showtimes at the same time.
            $hall = Hall::query()->whereKey($data['hall_id'])->lockForUpdate()->firstOrFail();
            $movie = Movie::query()->findOrFail($data['movie_id']);

            $newEnd = $startsAt->copy()->addMinutes(
                $movie->duration_minutes + self::CLEANING_BUFFER_MINUTES
            );

            // Any existing screening that starts before our end may overlap.
            $candidates = Showtime::query()
                ->with('movie')
                ->where('hall_id', $hall->id)
                ->where('starts_at', '<', $newEnd)
                ->where('starts_at', '>', $startsAt->copy()->subDays(2))
                ->get();

            foreach ($candidates as $existing) {
                $existingEnd = $existing->starts_at->copy()->addMinutes(
                    $existing->movie->duration_minutes + self::CLEANING_BUFFER_MINUTES
                );

                if ($startsAt->lt($existingEnd) && $newEnd->gt($existing->starts_at)) {
                    return true;
                }
            }

            Showtime::query()->create([
                'movie_id' => $movie->id,
                'hall_id' => $hall->id,
                'starts_at' => $startsAt,
                'price' => $data['price'],
            ]);

            return false;
        });

        if ($hasConflict) {
            return back()->withInput()->withErrors([
                'starts_at' => 'This hall is unavailable during the selected screening and 15-minute cleaning period. Choose another time or hall.',
            ]);
        }

        return redirect()->route('admin.showtimes.index')->with('success', 'Showtime added successfully.');
    }

    public function destroy(Showtime $showtime)
    {
        if ($showtime->bookings()->exists()) {
            return back()->with('error', 'This showtime has booking records and cannot be deleted.');
        }

        $showtime->delete();

        return redirect()->route('admin.showtimes.index')->with('success', 'Showtime deleted successfully.');
    }
}
