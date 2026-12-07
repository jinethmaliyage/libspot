<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seat_bookings', function (Blueprint $table) {
            $table->id();

            // Who booked, and which seat
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('seat_id')->constrained()->restrictOnDelete();

            // When
            $table->date('booking_date');
            $table->unsignedTinyInteger('start_hour'); // e.g. 9  = 9:00 AM
            $table->unsignedTinyInteger('end_hour');   // e.g. 11 = 11:00 AM

            // booked, cancelled, attended, no_show
            $table->string('status')->default('booked');

            $table->timestamps();

            // Make the common searches fast
            $table->index(['seat_id', 'booking_date']);
            $table->index(['user_id', 'booking_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seat_bookings');
    }
};