<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('deposit_proof_path', 500)->nullable();
            $table->string('deposit_proof_type', 100)->nullable();
            $table->timestamp('deposit_proof_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn(['deposit_proof_path', 'deposit_proof_type', 'deposit_proof_at']));
    }
};
