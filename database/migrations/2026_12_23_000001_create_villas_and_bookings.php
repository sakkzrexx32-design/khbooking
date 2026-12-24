<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('villas', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('location');
            $table->text('description');
            $table->decimal('price_per_night', 10, 2);
            $table->unsignedSmallInteger('max_guests');
            $table->unsignedSmallInteger('bedrooms');
            $table->string('image_url', 1000);
            $table->string('amenities', 1000)->default('');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 16)->unique();
            $table->foreignId('villa_id')->constrained()->restrictOnDelete();
            $table->string('guest_name');
            $table->string('phone', 40);
            $table->string('email')->nullable();
            $table->date('check_in');
            $table->date('check_out');
            $table->unsignedSmallInteger('guests');
            $table->string('event_type')->nullable();
            $table->text('notes')->nullable();
            $table->decimal('total_price', 10, 2);
            $table->string('status', 20)->default('pending')->index();
            $table->timestamps();
            $table->index(['villa_id', 'check_in', 'check_out']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('villas');
    }
};
