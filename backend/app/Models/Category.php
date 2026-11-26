<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Admin-managed list (B5). Switched off instead of deleted, so old listings keep it. */
class Category extends Model
{
    protected $fillable = ['name', 'slug', 'sort_order', 'is_active', 'icon'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    /**
     * Category-aware fields (B5). Land: no bedrooms, bathrooms, building size or floors,
     * land size required. Commercial, Offices, Retail, Industrial: no bedrooms.
     * Keyed by the seeded slugs (CategorySeeder); new categories allow every field.
     */
    public const NOT_ALLOWED = [
        'land' => ['bedrooms', 'bathrooms', 'size_m2', 'floors'],
        'commercial' => ['bedrooms'],
        'offices' => ['bedrooms'],
        'retail' => ['bedrooms'],
        'industrial' => ['bedrooms'],
    ];

    public const REQUIRED = ['land' => ['land_m2']];

    public function notAllowed(): array
    {
        return self::NOT_ALLOWED[$this->slug] ?? [];
    }

    public function required(): array
    {
        return self::REQUIRED[$this->slug] ?? [];
    }
}
