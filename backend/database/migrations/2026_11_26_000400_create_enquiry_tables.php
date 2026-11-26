<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Enquiries and leads (BACKEND_CHECKLIST §10; DEC-011, DEC-017, DEC-049, DEC-080)
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('users')->nullOnDelete();      // the listing's agent gets a copy
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();   // admin can reassign
            $table->enum('source', ['contact_form', 'property_form', 'service_form'])->default('contact_form');
            $table->string('type_label', 80)->nullable();                                         // the visitor's "What is this about?" choice
            $table->enum('route', ['sales', 'rentals', 'management', 'general', 'support'])->default('general')->index(); // mailbox key (DEC-080)
            $table->string('name', 120);
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('message');
            $table->timestamp('consent_at');                                                      // PDPA 2022 consent (F8, B18)
            $table->enum('status', ['new', 'pending_follow_up', 'contacted', 'qualified', 'converted', 'closed'])->default('new')->index();
            $table->timestamps();
        });

        Schema::create('enquiry_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enquiry_id')->constrained('enquiries')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('note');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enquiry_notes');
        Schema::dropIfExists('enquiries');
    }
};
