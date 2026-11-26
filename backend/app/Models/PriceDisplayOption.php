<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Fixed, Negotiable, Slightly negotiable, From, Price on request (DEC-039, DEC-051). */
class PriceDisplayOption extends Model
{
    protected function casts(): array
    {
        return ['shows_price' => 'boolean', 'is_active' => 'boolean'];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order');
    }
}
