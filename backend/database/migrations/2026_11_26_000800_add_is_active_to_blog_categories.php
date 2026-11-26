<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Insights categories can be switched off in Admin > Lists, like listing categories (B13a, DEC-111).
// Shipped in database/sql/upgrade-b13a-insights.sql for databases installed before B13a.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('blog_categories', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('sort_order');
        });
    }

    public function down(): void
    {
        Schema::table('blog_categories', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
