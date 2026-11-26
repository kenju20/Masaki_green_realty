<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Newsletter double opt-in (F24, DEC-109): a subscriber counts only once they confirm by email.
// Shipped as database/sql/upgrade-f24-newsletter.sql for databases installed before F24.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('newsletter_subscribers', function (Blueprint $table) {
            $table->timestamp('confirmed_at')->nullable()->after('consent_at');
        });
    }

    public function down(): void
    {
        Schema::table('newsletter_subscribers', function (Blueprint $table) {
            $table->dropColumn('confirmed_at');
        });
    }
};
