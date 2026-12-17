<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('checked_in_at')->nullable();
        });

        // Older pending reservations predate the expiry feature; release them on upgrade.
        DB::table('bookings')
            ->where('status', 'pending_payment')
            ->update(['expires_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['expires_at', 'checked_in_at']);
        });
    }
};
