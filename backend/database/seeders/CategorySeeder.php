<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// The 9 approved categories (Requirements v1.1 §6.1), icons as used by the React site
class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['Residential', 'residential', 'home'],
            ['Commercial', 'commercial', 'building'],
            ['Land', 'land', 'map'],
            ['Apartments', 'apartments', 'apartment'],
            ['Luxury Properties', 'luxury', 'star'],
            ['Offices', 'offices', 'briefcase'],
            ['Retail Spaces', 'retail', 'store'],
            ['Holiday Homes', 'holiday', 'sun'],
            ['Industrial Properties', 'industrial', 'factory'],
        ];
        foreach ($rows as $i => [$name, $slug, $icon]) {
            DB::table('categories')->updateOrInsert(['slug' => $slug], [
                'name' => $name, 'icon' => $icon, 'sort_order' => $i + 1, 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
