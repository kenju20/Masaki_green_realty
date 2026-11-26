<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Search areas: Dar es Salaam first (DEC-064). Starts with the areas the current listings use;
// Kisemvule (Mkuranga, Pwani) is included because a listing (MGR-0006) is there. Admin adds more.
class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['Dar es Salaam', 'Dar es Salaam', 'Masaki'],
            ['Dar es Salaam', 'Dar es Salaam', 'Oyster Bay'],
            ['Dar es Salaam', 'Dar es Salaam', 'Mikocheni B'],
            ['Dar es Salaam', 'Dar es Salaam', 'Msasani'],
            ['Dar es Salaam', 'Dar es Salaam', 'Mbezi Beach'],
            ['Dar es Salaam', 'Dar es Salaam', 'Mbezi Beach (Africana)'],
            ['Dar es Salaam', 'Dar es Salaam', 'Madale'],
            ['Dar es Salaam', 'Dar es Salaam', 'Tabata'],
            ['Dar es Salaam', 'Dar es Salaam', 'Magomeni Makuti'],
            ['Dar es Salaam', 'Dar es Salaam', 'Kariakoo'],
            ['Pwani', 'Mkuranga', 'Kisemvule'],
        ];
        foreach ($rows as $i => [$region, $city, $area]) {
            DB::table('locations')->updateOrInsert(['region' => $region, 'city' => $city, 'area' => $area], [
                'slug' => Str::slug($area.'-'.($city === $region ? $region : $city)),
                'sort_order' => $i + 1, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
