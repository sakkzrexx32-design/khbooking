<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('villas', function (Blueprint $table) {
            $table->string('name_km')->nullable();
            $table->text('description_km')->nullable();
            $table->decimal('weekend_price', 10, 2)->nullable();
            $table->decimal('holiday_price', 10, 2)->nullable();
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('locale', 5)->default('en');
            $table->decimal('deposit_amount', 10, 2)->nullable();
            $table->timestamp('deposit_paid_at')->nullable();
        });

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('session_id')->unique();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('amount_cents');
            $table->string('currency', 10);
            $table->string('status', 30)->default('initiated');
            $table->string('payment_status', 30)->default('pending');
            $table->string('stripe_payment_intent_id')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn(['locale', 'deposit_amount', 'deposit_paid_at']));
        Schema::table('villas', fn (Blueprint $table) => $table->dropColumn(['name_km', 'description_km', 'weekend_price', 'holiday_price']));
    }
};
