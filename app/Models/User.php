<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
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
     * "role" is NOT here on purpose, so nobody can make
     * themselves a librarian by changing the register form.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * Fields that are hidden when the user is turned into JSON.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Tell Laravel how to treat some fields.
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Is this user a librarian?
     */
    public function isLibrarian(): bool
    {
        return $this->role === self::ROLE_LIBRARIAN;
    }

    /**
     * Is this user a student?
     */
    public function isStudent(): bool
    {
        return $this->role === self::ROLE_STUDENT;
    }
}