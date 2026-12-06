<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seats', function (Blueprint $table) {
            $table->id();

            // Which zone this seat is in.
            // restrictOnDelete = a zone that still has seats cannot be deleted.
            $table->foreignId('zone_id')->constrained()->restrictOnDelete();

            $table->string('code')->unique();            // e.g. Q-01
            $table->boolean('is_active')->default(true); // librarian can switch a seat off
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seats');
    }
};