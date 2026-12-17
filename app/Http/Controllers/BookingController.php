<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\Showtime;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingController extends Controller
{
    private const MAX_SEATS = 8;

    public function index(Request $request)
    {
        $customerBookings = $request->user()->bookings();
        $bookings = (clone $customerBookings)
            ->with(['showtime.movie', 'showtime.hall', 'seats', 'payment'])
            ->latest()
            ->paginate(10);

        $analytics = [
            'total_bookings' => (clone $customerBookings)->count(),
            'confirmed_bookings' => (clone $customerBookings)->where('status', 'confirmed')->count(),
            'total_spent' => (clone $customerBookings)->where('status', 'confirmed')->whereHas('payment', fn ($q) => $q->where('status', 'successful'))->sum('total_price'),
            'upcoming' => (clone $customerBookings)->where('status', 'confirmed')->whereHas('showtime', fn ($q) => $q->where('starts_at', '>', now()))->count(),
        ];
        $monthlySpending = collect(range(5, 0))->map(function (int $monthsAgo) use ($request) {
            $month = now()->startOfMonth()->subMonths($monthsAgo);
            $amount = $request->user()->bookings()
                ->where('status', 'confirmed')
                ->whereHas('payment', fn ($q) => $q->where('status', 'successful'))
                ->whereBetween('created_at', [$month->copy()->startOfMonth(), $month->copy()->endOfMonth()])
                ->sum('total_price');
            return ['label' => $month->format('M'), 'amount' => (float) $amount];
        });

        return view('bookings.index', compact('bookings', 'analytics', 'monthlySpending'));
    }

    public function show(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 403);

        $booking->load(['showtime.movie', 'showtime.hall', 'seats', 'user', 'payment']);

        return view('bookings.show', compact('booking'));
    }

    public function create(Showtime $showtime)
    {
        $showtime->load(['movie', 'hall']);

        if ($showtime->starts_at->isPast()) {
            return redirect()->route('movies.show', $showtime->movie_id)
                ->with('error', 'That showing has already started.');
        }

        $taken = $showtime->takenSeats();
        $maxSeats = self::MAX_SEATS;

        return view('bookings.create', compact('showtime', 'taken', 'maxSeats'));
    }

    public function store(Request $request, Showtime $showtime)
    {
        $data = $request->validate([
            'seats' => ['required', 'array', 'min:1', 'max:'.self::MAX_SEATS],
            'seats.*' => ['required', 'string', 'distinct', 'max:4'],
        ], [
            'seats.required' => 'Please select at least one seat.',
            'seats.min' => 'Please select at least one seat.',
            'seats.max' => 'You can book up to '.self::MAX_SEATS.' seats per booking.',
            'seats.*.distinct' => 'A seat can only be selected once.',
        ]);

        $data['seats'] = array_map('strtoupper', $data['seats']);
        if (count(array_unique($data['seats'])) !== count($data['seats'])) {
            return back()->withInput()->withErrors(['seats' => 'Each seat can only be selected once.']);
        }
        $showtime->load('hall');
        foreach ($data['seats'] as $seat) {
            if (! $showtime->hall->hasSeat($seat)) {
                return back()->withInput()->withErrors(['seats' => "Seat {$seat} does not exist in this hall."]);
            }
        }

        try {
            $booking = DB::transaction(function () use ($request, $showtime, $data) {
                // Lock the showtime so simultaneous requests cannot both pass
                // the availability check. The unique DB index is a second guard.
                $lockedShowtime = Showtime::query()
                    ->whereKey($showtime->id)
                    ->lockForUpdate()
                    ->firstOrFail();
                $lockedShowtime->load('hall');

                $expiredBookings = Booking::query()
                    ->where('showtime_id', $lockedShowtime->id)
                    ->where('status', 'pending_payment')
                    ->whereNotNull('expires_at')
                    ->where('expires_at', '<=', now())
                    ->lockForUpdate()
                    ->get();

                foreach ($expiredBookings as $expiredBooking) {
                    $expiredBooking->seats()->delete();
                    $expiredBooking->update(['status' => 'expired']);
                }

                if ($lockedShowtime->starts_at->isPast()) {
                    return null;
                }

                $alreadyTaken = $lockedShowtime->seats()
                    ->whereIn('seat', $data['seats'])
                    ->pluck('seat')
                    ->all();

                if ($alreadyTaken !== []) {
                    return null;
                }

                $reference = $this->generateReference();
                $booking = Booking::query()->create([
                    'user_id' => $request->user()->id,
                    'showtime_id' => $lockedShowtime->id,
                    'reference' => $reference,
                    'total_price' => round((float) $lockedShowtime->price * count($data['seats']), 2),
                    'status' => 'pending_payment',
                    'expires_at' => now()->addMinutes(10),
                ]);

                foreach ($data['seats'] as $seat) {
                    $booking->seats()->create([
                        'showtime_id' => $lockedShowtime->id,
                        'seat' => strtoupper($seat),
                    ]);
                }

                return $booking;
            });
        } catch (UniqueConstraintViolationException) {
            return back()->withInput()->withErrors([
                'seats' => 'One or more seats were just taken. Please refresh and select different seats.',
            ]);
        }

        if (! $booking) {
            return back()->withInput()->withErrors([
                'seats' => 'This showing has started or one or more selected seats have just been booked. Please refresh and try again.',
            ]);
        }

        return redirect()->route('payments.show', $booking)
            ->with('success', 'Seats reserved temporarily. Choose a payment method to complete your booking.');
    }

    public function destroy(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 403);

        $cancelled = DB::transaction(function () use ($booking) {
            $lockedBooking = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $lockedShowtime = Showtime::query()->whereKey($lockedBooking->showtime_id)->lockForUpdate()->firstOrFail();

            if (! in_array($lockedBooking->status, ['confirmed', 'pending_payment'], true)
                || $lockedShowtime->starts_at->isPast()
                || $lockedBooking->checked_in_at) {
                return false;
            }

            $lockedBooking->seats()->delete();
            $lockedBooking->update(['status' => 'cancelled']);
            $lockedBooking->payment()?->update(['status' => 'cancelled']);

            return true;
        });

        if (! $cancelled) {
            return back()->with('error', 'This booking can no longer be cancelled.');
        }

        return back()->with('success', "Booking {$booking->reference} was cancelled and its seats are available again.");
    }

    private function generateReference(): string
    {
        do {
            $reference = strtoupper(Str::random(10));
        } while (Booking::query()->where('reference', $reference)->exists());

        return $reference;
    }
}
