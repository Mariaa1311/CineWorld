<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Showtime extends Model
{
    protected $fillable = ['movie_id', 'hall_id', 'starts_at', 'price'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'price' => 'decimal:2',
        ];
    }

    public function movie(): BelongsTo
    {
        return $this->belongsTo(Movie::class);
    }

    public function hall(): BelongsTo
    {
        return $this->belongsTo(Hall::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** One row per booked seat for this showing. */
    public function seats(): HasMany
    {
        return $this->hasMany(BookingSeat::class);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('starts_at', '>', now());
    }

    /** @return array<int, string> */
    public function takenSeats(): array
    {
        return $this->seats()
            ->whereHas('booking', function ($query) {
                $query->where(function ($active) {
                    $active->where('status', 'confirmed')
                        ->orWhere(function ($pending) {
                            $pending->where('status', 'pending_payment')
                                ->where(function ($expiry) {
                                    $expiry->whereNull('expires_at')->orWhere('expires_at', '>', now());
                                });
                        });
                });
            })
            ->pluck('seat')->all();
    }

    public function seatsLeft(): int
    {
        return max(0, $this->hall->capacity() - count($this->takenSeats()));
    }
}
