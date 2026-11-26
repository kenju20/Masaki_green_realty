<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

// Starting data for a new site (B2; DEPLOYMENT.md §2.5). Exported to database/sql/seed.sql.
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CategorySeeder::class,
            AmenitySeeder::class,
            LocationSeeder::class,
            PriceDisplayOptionSeeder::class,
            BlogCategorySeeder::class,
            SettingSeeder::class,
            SuperAdminSeeder::class,
        ]);
    }
}
