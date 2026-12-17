<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TicketVerificationController extends Controller
{
    public function index(Request $request)
    {
        $booking = null;
        if ($request->filled('reference')) {
            $booking = Booking::query()
                ->with(['user', 'showtime.movie', 'showtime.hall', 'seats', 'payment'])
                ->where('reference', strtoupper(trim($request->query('reference'))))
                ->first();
        }

        return view('admin.tickets.verify', compact('booking'));
    }

    public function checkIn(Request $request, Booking $booking)
    {
        $result = DB::transaction(function () use ($booking) {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            $locked->load(['showtime', 'payment']);

            if ($locked->status !== 'confirmed' || $locked->payment?->status !== 'successful') return 'invalid';
            if ($locked->showtime->starts_at->isPast()) return 'past';
            if ($locked->checked_in_at) return 'used';

            $locked->update(['checked_in_at' => now()]);
            return 'success';
        });

        if ($result === 'success') {
            return redirect()->route('admin.tickets.verify', ['reference' => $booking->reference])
                ->with('success', 'Ticket verified. Customer checked in successfully.');
        }

        $message = match ($result) {
            'used' => 'This ticket has already been checked in.',
            'past' => 'This screening has already started or ended.',
            default => 'Invalid ticket. Only confirmed paid bookings can be checked in.',
        };

        return redirect()->route('admin.tickets.verify', ['reference' => $booking->reference])->with('error', $message);
    }
}
