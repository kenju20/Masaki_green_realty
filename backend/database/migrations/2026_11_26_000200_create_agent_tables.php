<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Agents apply, admin approves (DEC-014, DEC-041); admin controls shown details (DEC-019)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_applications', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email');
            $table->string('phone', 30);
            $table->string('photo_path')->nullable();
            $table->text('bio')->nullable();
            $table->text('areas')->nullable();
            $table->string('specialty', 160)->nullable();
            $table->timestamp('agreed_terms_at');
            $table->enum('status', ['submitted', 'under_review', 'more_info_needed', 'approved', 'rejected'])->default('submitted')->index();
            $table->text('admin_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            // Set when approval creates the agent account
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('email');
        });

        Schema::create('agent_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('display_name', 120);
            $table->string('slug', 140)->unique();
            $table->string('phone', 30)->nullable();
            $table->string('photo_path')->nullable();
            $table->text('bio')->nullable();
            $table->text('areas')->nullable();
            $table->string('specialty', 160)->nullable();
            $table->timestamps();
        });

        // Which agent details appear on the website (DEC-019; per-agent vs site-wide still open)
        Schema::create('agent_display_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->boolean('show_name')->default(true);
            $table->boolean('show_photo')->default(true);
            $table->boolean('show_bio')->default(true);
            $table->boolean('show_phone')->default(false);
            $table->boolean('show_email')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_display_settings');
        Schema::dropIfExists('agent_profiles');
        Schema::dropIfExists('agent_applications');
    }
};
