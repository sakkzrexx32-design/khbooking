<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('deposit_reminded_at')->nullable();
        });
        DB::table('bookings')->where('status', 'confirmed')->update(['confirmed_at' => DB::raw('updated_at')]);
        Schema::create('cron_runs', function (Blueprint $table) {
            $table->string('run_id', 120)->primary();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn(['confirmed_at', 'deposit_reminded_at']));
        Schema::dropIfExists('cron_runs');
    }
};
