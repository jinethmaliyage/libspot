<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SeatBooking extends Model
{
    // Booking statuses
    public const STATUS_BOOKED = 'booked';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_ATTENDED = 'attended';
    public const STATUS_NO_SHOW = 'no_show';

    protected $fillable = [
        'user_id',
        'seat_id',
        'booking_date',
        'start_hour',
        'end_hour',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'start_hour' => 'integer',
            'end_hour' => 'integer',
        ];
    }

    /**
     * The student who made the booking.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The seat that was booked.
     */
    public function seat(): BelongsTo
    {
        return $this->belongsTo(Seat::class);
    }

    /**
     * Only bookings that still hold the seat (not cancelled).
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_BOOKED, self::STATUS_ATTENDED]);
    }

    /**
     * Number of hours in this booking.
     */
    public function hours(): int
    {
        return $this->end_hour - $this->start_hour;
    }

    /**
     * Nice time text, for example "9:00 AM - 11:00 AM".
     */
    public function timeRange(): string
    {
        $start = $this->booking_date->copy()->setTime($this->start_hour, 0)->format('g:i A');
        $end = $this->booking_date->copy()->setTime($this->end_hour, 0)->format('g:i A');

        return "{$start} - {$end}";
    }
}