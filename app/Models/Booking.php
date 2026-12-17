<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Booking extends Model
{
    protected $fillable = [
        'user_id', 'showtime_id', 'reference', 'total_price',
        'status', 'expires_at', 'checked_in_at',
    ];

    protected function casts(): array
    {
        return [
            'total_price' => 'decimal:2',
            'expires_at' => 'datetime',
            'checked_in_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function showtime(): BelongsTo { return $this->belongsTo(Showtime::class); }
    public function seats(): HasMany { return $this->hasMany(BookingSeat::class); }
    public function payment(): HasOne { return $this->hasOne(Payment::class); }

    public function isCancellable(): bool
    {
        return in_array($this->status, ['confirmed', 'pending_payment'], true)
            && $this->showtime->starts_at->isFuture()
            && ! $this->checked_in_at;
    }

    public function isExpired(): bool
    {
        return $this->status === 'pending_payment'
            && $this->expires_at !== null
            && $this->expires_at->isPast();
    }
}
