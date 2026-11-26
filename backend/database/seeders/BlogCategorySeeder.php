<?php

namespace Database\Seeders;

use App\Models\BlogCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Insights categories used by the current articles (src/data/articles.js; B13a, DEC-111). */
class BlogCategorySeeder extends Seeder
{
    public const NAMES = [
        'Property Investment', 'Buying and Selling Guides', 'Renting and Leasing', 'Property Management',
        'Tanzania Real Estate Market', 'Property News and Updates', 'Home and Lifestyle',
    ];

    public function run(): void
    {
        foreach (self::NAMES as $i => $name) {
            BlogCategory::updateOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'sort_order' => $i + 1]);
        }
    }
}
