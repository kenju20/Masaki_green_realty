<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Listings (BACKEND_CHECKLIST §5, §6; DEC-023, DEC-030, DEC-034, DEC-039, DEC-040, DEC-047, DEC-051, DEC-075)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();          // e.g. MGR-0001
            $table->string('slug', 200)->unique();              // from the details at upload, stable after publishing (DEC-047)
            $table->foreignId('agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('category_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('location_id')->constrained('locations')->restrictOnDelete();
            $table->enum('transaction', ['sale', 'rent'])->index();
            $table->enum('rent_term', ['month', 'year'])->nullable();
            // The agent's entered price and currency are official (DEC-021); currency rule pending a lawyer (DEC-075)
            $table->decimal('price', 18, 2)->nullable();
            $table->enum('currency', ['TZS', 'USD'])->default('TZS');
            $table->foreignId('price_display_option_id')->nullable()->constrained('price_display_options')->nullOnDelete();
            $table->unsignedSmallInteger('bedrooms')->nullable();   // null on Land (category-aware validation in B5)
            $table->unsignedSmallInteger('bathrooms')->nullable();
            $table->decimal('size_m2', 12, 2)->nullable();
            $table->decimal('land_m2', 14, 2)->nullable();
            $table->string('floors', 40)->nullable();
            $table->enum('availability', ['available', 'reserved', 'sold', 'rented', 'unavailable'])->default('available')->index();
            // Every listing is approved by admin before it goes live (DEC-023)
            $table->enum('publication', ['draft', 'pending_review', 'published', 'archived'])->default('draft')->index();
            $table->text('review_comment')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->boolean('featured')->default(false);         // admin only
            $table->string('meta_title', 160)->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->timestamps();
            $table->softDeletes();                               // permanent deletion: Super admin only (DEC-028)
            $table->index(['currency', 'price']);
        });

        // Translatable text (DEC-040); English at launch (DEC-063); machine translations marked (DEC-042)
        Schema::create('property_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->string('locale', 8);
            $table->string('title', 200);
            $table->string('short_description', 400)->nullable();
            $table->longText('description')->nullable();
            $table->json('highlights')->nullable();
            $table->boolean('is_machine_translated')->default(false);
            $table->timestamps();
            $table->unique(['property_id', 'locale']);
        });

        Schema::create('property_amenity', function (Blueprint $table) {
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->foreignId('amenity_id')->constrained('amenities')->cascadeOnDelete();
            $table->primary(['property_id', 'amenity_id']);
        });

        // Files live in public_html/uploads (uploads disk, DEC-081); no watermarking (DEC-030)
        Schema::create('property_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('width')->nullable();
            $table->unsignedSmallInteger('height')->nullable();
            $table->string('caption', 200)->nullable();
            $table->string('alt', 200)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_cover')->default(false);
            $table->timestamps();
        });

        // Stored on the hosting, no processing (DEC-034; no FFmpeg)
        Schema::create('property_videos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained('properties')->cascadeOnDelete();
            $table->string('path');
            $table->string('mime', 60)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->string('caption', 200)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('property_videos');
        Schema::dropIfExists('property_images');
        Schema::dropIfExists('property_amenity');
        Schema::dropIfExists('property_translations');
        Schema::dropIfExists('properties');
    }
};
