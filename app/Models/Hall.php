<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Hall extends Model
{
    protected $fillable = ['name', 'seat_rows', 'seats_per_row'];

    public function showtimes(): HasMany
    {
        return $this->hasMany(Showtime::class);
    }

    public function capacity(): int
    {
        return $this->seat_rows * $this->seats_per_row;
    }

    /** @return array<int, string> Row letters, e.g. ['A', 'B', 'C'] */
    public function rowLetters(): array
    {
        return array_slice(range('A', 'Z'), 0, $this->seat_rows);
    }

    /** Is a label like "B7" a real seat in this hall? */
    public function hasSeat(string $label): bool
    {
        if (! preg_match('/^([A-Z])(\d{1,2})$/', $label, $m)) {
            return false;
        }

        $row = ord($m[1]) - 64;
        $number = (int) $m[2];

        return $row >= 1 && $row <= $this->seat_rows
            && $number >= 1 && $number <= $this->seats_per_row;
    }
}
