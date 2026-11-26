<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** B2 database checks (plan/docs/DATABASE_SCHEMA.md). */
class DatabaseTest extends TestCase
{
    use RefreshDatabase;

    public const TABLES = [
        'users', 'password_reset_tokens', 'jobs', 'job_batches', 'failed_jobs',
        'categories', 'amenities', 'locations', 'price_display_options',
        'agent_applications', 'agent_profiles', 'agent_display_settings',
        'properties', 'property_translations', 'property_amenity', 'property_images', 'property_videos',
        'enquiries', 'enquiry_notes', 'exchange_rates', 'pages', 'page_translations',
        'blog_categories', 'blog_posts', 'tags', 'post_tag', 'testimonials', 'team_members',
        'settings', 'activity_log', 'newsletter_subscribers',
        'faq_groups', 'faqs', // B13b (DEC-112)
    ];

    public function test_all_planned_tables_exist(): void
    {
        foreach (self::TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), "Missing table: $table");
        }
        $this->assertFalse(Schema::hasTable('sessions'), 'Sessions use files (DEC-081)');
        $this->assertFalse(Schema::hasTable('cache'), 'Cache uses files (DEC-081)');
    }

    public function test_key_columns_follow_the_decisions(): void
    {
        $this->assertTrue(Schema::hasColumns('users', ['role', 'status', 'phone', 'last_login_at']));
        $this->assertTrue(Schema::hasColumns('properties', [
            'reference', 'slug', 'transaction', 'price', 'currency', 'price_display_option_id',
            'availability', 'publication', 'approved_by', 'featured', 'deleted_at',
        ]));
        $this->assertTrue(Schema::hasColumns('enquiries', ['route', 'type_label', 'consent_at', 'status']));
        $this->assertTrue(Schema::hasColumns('newsletter_subscribers', ['consent_at', 'unsubscribe_token', 'unsubscribed_at']));
    }

    public function test_seeders_create_the_starting_data_and_can_run_twice(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(9, DB::table('categories')->count());
        $this->assertSame(16, DB::table('amenities')->count());
        $this->assertSame(11, DB::table('locations')->count());
        $this->assertSame(10, DB::table('locations')->where('region', 'Dar es Salaam')->count());
        $this->assertSame(
            ['fixed', 'negotiable', 'slightly_negotiable', 'from', 'on_request'],
            DB::table('price_display_options')->orderBy('sort_order')->pluck('code')->all(),
        );
        $this->assertSame('Masaki Green Realty Limited', DB::table('settings')->where('key', 'legal_name')->value('value'));
        $this->assertSame(1, DB::table('users')->count());
    }

    public function test_first_super_admin_has_no_password(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = DB::table('users')->where('role', 'super_admin')->first();
        $this->assertSame('admin@masakigreenrealty.co.tz', $admin->email);
        $this->assertNull($admin->password);
    }

    public function test_role_cannot_be_mass_assigned(): void
    {
        $user = User::create(['name' => 'Test', 'email' => 't@example.test', 'password' => 'x', 'role' => 'super_admin']);

        $this->assertSame('client', $user->fresh()->role);
    }
}
