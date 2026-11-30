<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Typed locations on listings (B21, DEC-124): who typed a location in, and whether an admin has
// reviewed it. Existing rows count as reviewed. Shipped in database/sql/upgrade-b21-locations.sql.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->boolean('is_reviewed')->default(true)->index()->after('is_active'); // 0 = added by an agent, not yet reviewed
            $table->foreignId('created_by')->nullable()->after('is_reviewed')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropIndex(['is_reviewed']);
            $table->dropColumn('is_reviewed');
        });
    }
};
