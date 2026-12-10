<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    // The two roles used in LibSpot
    public const ROLE_STUDENT = 'student';
    public const ROLE_LIBRARIAN = 'librarian';

    /**
     * Fields that can be filled from a form.
     * "role", "no_show_strikes" and "blocked_until" are NOT here on purpose,
     * so a student can never change them through a form.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'blocked_until' => 'datetime',
            'no_show_strikes' => 'integer',
        ];
    }

    public function isLibrarian(): bool
    {
        return $this->role === self::ROLE_LIBRARIAN;
    }

    public function isStudent(): bool
    {
        return $this->role === self::ROLE_STUDENT;
    }

    /**
     * Is this student blocked from booking right now?
     */
    public function isBlocked(): bool
    {
        return $this->blocked_until !== null && $this->blocked_until->isFuture();
    }

    /**
     * A student can have many seat bookings.
     */
    public function seatBookings(): HasMany
    {
        return $this->hasMany(SeatBooking::class);
    }

    /**
     * A student can have many book reservations.
     */
    public function bookReservations(): HasMany
    {
        return $this->hasMany(BookReservation::class);
    }
}