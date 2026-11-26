<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// The amenities already used on the website's listings; admin adds more (B5)
class AmenitySeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'Air conditioning', 'Backup power', 'Balcony', 'Elevator', 'Furnished', 'Garden',
            'Gym', 'Internet', 'Parking', 'Security', 'Storage', 'Swimming pool',
            'Washroom', 'Water supply', 'Access road', 'Title deed',
        ];
        foreach ($names as $i => $name) {
            DB::table('amenities')->updateOrInsert(['slug' => Str::slug($name)], [
                'name' => $name, 'sort_order' => $i + 1, 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
