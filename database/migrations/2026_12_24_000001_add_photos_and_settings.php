<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('villas', function (Blueprint $table) {
            $table->string('image_url', 1000)->nullable()->change();
        });

        Schema::create('villa_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('villa_id')->constrained()->cascadeOnDelete();
            $table->string('storage_path', 500);
            $table->string('original_filename')->nullable();
            $table->string('content_type', 100);
            $table->unsignedInteger('size');
            $table->boolean('is_deleted')->default(false);
            $table->timestamps();
            $table->index(['villa_id', 'is_deleted']);
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->text('value')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('villa_photos');
    }
};
