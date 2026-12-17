<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Movie extends Model
{
    protected $fillable = [
        'title', 'genre', 'duration_minutes', 'rating',
        'release_date', 'poster_url', 'trailer_url', 'description',
    ];

    protected function casts(): array
    {
        return ['release_date' => 'date'];
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(MovieReview::class);
    }

    public function showtimes(): HasMany
    {
        return $this->hasMany(Showtime::class);
    }
}
