<?php

namespace App\Console\Commands;

use App\Models\Booking;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpirePendingBookings extends Command
{
    protected $signature = 'bookings:expire-pending';
    protected $description = 'Expire unpaid bookings and release their seats';

    public function handle(): int
    {
        $ids = Booking::query()
            ->where('status', 'pending_payment')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->pluck('id');

        foreach ($ids as $id) {
            DB::transaction(function () use ($id) {
                $booking = Booking::query()->whereKey($id)->lockForUpdate()->first();
                if ($booking && $booking->status === 'pending_payment' && $booking->expires_at?->isPast()) {
                    $booking->seats()->delete();
                    $booking->update(['status' => 'expired']);
                }
            });
        }

        $this->info($ids->count() . ' expired reservation(s) processed.');
        return self::SUCCESS;
    }
}
