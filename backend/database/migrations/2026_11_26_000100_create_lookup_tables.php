<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Admin-managed lists used by listings (B2; BACKEND_CHECKLIST §2, §5)
return new class extends Migration
{
    public function up(): void
    {
        // The 9 approved categories (Requirements v1.1 §6.1)
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 80)->unique();
            $table->string('icon', 40)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('amenities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('slug', 80)->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Region > city > area. Dar es Salaam areas first; admin adds more (DEC-064)
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->string('region', 80);
            $table->string('city', 80);
            $table->string('area', 120);
            $table->string('slug', 160)->unique();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['region', 'city', 'area']);
        });

        // Per-listing price display (DEC-039, DEC-051)
        Schema::create('price_display_options', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('label', 80);
            $table->boolean('shows_price')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('price_display_options');
        Schema::dropIfExists('locations');
        Schema::dropIfExists('amenities');
        Schema::dropIfExists('categories');
    }
};
