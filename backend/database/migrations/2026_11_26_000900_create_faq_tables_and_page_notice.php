<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// FAQ managed in Admin > FAQ, and the per-page "pending legal review" notice (B13b, DEC-110, DEC-112).
// Shipped in database/sql/upgrade-b13b-content.sql for databases installed before B13b.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faq_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->text('note')->nullable();                  // e.g. "General information, not legal advice"
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('faq_group_id')->constrained('faq_groups')->restrictOnDelete();
            $table->string('question', 300);
            $table->text('answer');                            // simple editor text (paragraphs, bullet lists)
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true)->index();
            $table->timestamps();
        });
        Schema::table('pages', function (Blueprint $table) {
            // Privacy, Terms, Cookies: switched off by the Super admin once the lawyer approves the page
            $table->boolean('show_draft_notice')->default(true)->after('key');
        });
    }

    public function down(): void
    {
        Schema::table('pages', fn (Blueprint $table) => $table->dropColumn('show_draft_notice'));
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('faq_groups');
    }
};
