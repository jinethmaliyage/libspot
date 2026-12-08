<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // How many no-shows since the last block (resets to 0 after a block)
            $table->unsignedTinyInteger('no_show_strikes')->default(0)->after('role');

            // If set and in the future, the student cannot book
            $table->timestamp('blocked_until')->nullable()->after('no_show_strikes');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['no_show_strikes', 'blocked_until']);
        });
    }
};