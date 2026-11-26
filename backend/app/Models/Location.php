<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Region / city / area, managed by admin (B5). Switched off instead of deleted. */
class Location extends Model
{
    protected $fillable = ['region', 'city', 'area', 'slug', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('region')->orderBy('city')->orderBy('area');
    }

    public function label(): string
    {
        return $this->area.', '.($this->city === $this->region ? $this->city : $this->city.', '.$this->region);
    }
}
