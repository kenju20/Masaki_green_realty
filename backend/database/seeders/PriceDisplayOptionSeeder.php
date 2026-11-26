<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// Per-listing price display options (DEC-039, DEC-051); admin can add more
class PriceDisplayOptionSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['fixed', 'Fixed', true],
            ['negotiable', 'Negotiable', true],
            ['slightly_negotiable', 'Slightly negotiable', true],
            ['from', 'From', true],
            ['on_request', 'Price on request', false],
        ];
        foreach ($rows as $i => [$code, $label, $showsPrice]) {
            DB::table('price_display_options')->updateOrInsert(['code' => $code], [
                'label' => $label, 'shows_price' => $showsPrice, 'sort_order' => $i + 1, 'is_active' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
