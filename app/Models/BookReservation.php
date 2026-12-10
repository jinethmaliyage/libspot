<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookReservation extends Model
{
    // Reservation statuses (as saved in the database)
    public const STATUS_RESERVED = 'reserved';
    public const STATUS_COLLECTED = 'collected';
    public const STATUS_RETURNED = 'returned';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'user_id',
        'book_id',
        'status',
        'expires_at',
        'collected_at',
        'returned_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'collected_at' => 'datetime',
            'returned_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /**
     * Reservations that are using up a copy right now.
     * That means collected (the student has the book),
     * OR reserved and the 48 hours are not over yet.
     */
    public function scopeHoldingCopy(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where('status', self::STATUS_COLLECTED)
                ->orWhere(function (Builder $q) {
                    $q->where('status', self::STATUS_RESERVED)
                        ->where('expires_at', '>', now());
                });
        });
    }

    /**
     * Reserved, but the student didn't collect it in time.
     */
    public function isExpired(): bool
    {
        return $this->status === self::STATUS_RESERVED && $this->expires_at->isPast();
    }

    /**
     * The status to show on screen. Shows "expired" when the time is up.
     */
    public function displayStatus(): string
    {
        return $this->isExpired() ? 'expired' : $this->status;
    }
}