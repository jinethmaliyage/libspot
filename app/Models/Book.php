<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    protected $fillable = [
        'title',
        'author',
        'isbn',
        'category',
        'total_copies',
    ];

    protected function casts(): array
    {
        return [
            'total_copies' => 'integer',
        ];
    }

    /**
     * A book can have many reservations over time.
     */
    public function reservations(): HasMany
    {
        return $this->hasMany(BookReservation::class);
    }

    /**
     * How many copies are free right now.
     * Total copies minus the ones being held or borrowed.
     */
    public function availableCopies(): int
    {
        $taken = $this->reservations()->holdingCopy()->count();

        return max(0, $this->total_copies - $taken);
    }
}