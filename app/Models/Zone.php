<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Zone extends Model
{
    protected $fillable = [
        'name',
        'description',
    ];

    /**
     * One zone has many seats.
     */
    public function seats(): HasMany
    {
        return $this->hasMany(Seat::class);
    }
}