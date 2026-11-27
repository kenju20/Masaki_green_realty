<?php

namespace Tests\Feature;

use Database\Seeders\EndToEndSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/** The browser tests' data makes accounts with a known password: never on the live site (B19, DEC-121). */
class BrowserTestDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_browser_test_data_refuses_to_run_on_the_live_site(): void
    {
        $this->app['env'] = 'production';
        $this->expectException(RuntimeException::class);
        $this->app->make(EndToEndSeeder::class)->run(); // straight to the seeder: db:seed itself would stop to ask first
    }

    public function test_it_is_not_part_of_the_sql_files_or_the_normal_seeders(): void
    {
        foreach (['database/sql/schema.sql', 'database/sql/seed.sql'] as $f) {
            $this->assertStringNotContainsString('example.test', file_get_contents(base_path($f)));
        }
        $this->assertStringNotContainsString('EndToEnd', file_get_contents(database_path('seeders/DatabaseSeeder.php')));
    }

    public function test_it_makes_the_test_accounts_elsewhere(): void
    {
        $this->seed(EndToEndSeeder::class);
        $this->assertDatabaseHas('users', ['email' => 'test-client@example.test', 'role' => 'client']);
        $this->assertDatabaseHas('users', ['email' => 'test-super@example.test', 'role' => 'super_admin']);
    }
}
