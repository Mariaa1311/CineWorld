<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Notifications\BookingConfirmed;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    private const METHODS = [
        'aba_pay' => 'ABA Pay',
        'acleda' => 'ACLEDA',
        'wing' => 'Wing',
        'card' => 'Credit / Debit Card',
        'cash' => 'Cash at Cinema',
    ];

    public function show(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 403);
        $booking->load(['showtime.movie', 'showtime.hall', 'seats', 'payment']);

        if ($booking->status === 'pending_payment' && $booking->expires_at && $booking->expires_at->isPast()) {
            $this->expire($booking);
            return redirect()->route('bookings.index')->with('error', 'Your seat reservation expired. Please book again.');
        }

        if ($booking->status === 'confirmed') return redirect()->route('bookings.show', $booking);
        if ($booking->status !== 'pending_payment') {
            return redirect()->route('bookings.index')->with('error', 'This booking is no longer awaiting payment.');
        }

        return view('payments.show', ['booking' => $booking, 'methods' => self::METHODS]);
    }

    public function process(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 403);
        $data = $request->validate(['payment_method' => ['required', 'in:aba_pay,acleda,wing,card,cash']]);

        $ok = DB::transaction(function () use ($booking, $data) {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending_payment') return false;
            if (($locked->expires_at && $locked->expires_at->isPast())
                || $locked->showtime()->firstOrFail()->starts_at->isPast()) {
                $locked->seats()->delete();
                $locked->update(['status' => 'expired']);
                return false;
            }

            $locked->payment()->updateOrCreate(
                ['booking_id' => $locked->id],
                [
                    'payment_method' => $data['payment_method'],
                    'amount' => $locked->total_price,
                    'status' => 'successful',
                    'transaction_reference' => 'DEMO-' . strtoupper(Str::random(12)),
                    'paid_at' => now(),
                ]
            );
            $locked->update(['status' => 'confirmed', 'expires_at' => null]);
            return true;
        });

        if (! $ok) {
            return redirect()->route('bookings.index')
                ->with('error', 'Payment window expired or booking is no longer valid. Please reserve seats again.');
        }

        $booking->refresh()->load(['user', 'showtime.movie', 'showtime.hall', 'seats', 'payment']);
        try {
            Notification::route('mail', $booking->user->email)->notify(new BookingConfirmed($booking));
        } catch (\Throwable $exception) {
            report($exception);
        }

        return redirect()->route('bookings.show', $booking)
            ->with('success', 'Demo payment successful! Your booking is confirmed.');
    }

    public function cancel(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 403);

        DB::transaction(function () use ($booking) {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'pending_payment') {
                $locked->seats()->delete();
                $locked->payment()?->update(['status' => 'cancelled']);
                $locked->update(['status' => 'cancelled']);
            }
        });

        return redirect()->route('bookings.index')->with('success', 'Pending booking cancelled and seats released.');
    }

    private function expire(Booking $booking): void
    {
        DB::transaction(function () use ($booking) {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'pending_payment' && $locked->expires_at?->isPast()) {
                $locked->seats()->delete();
                $locked->update(['status' => 'expired']);
            }
        });
    }
}
