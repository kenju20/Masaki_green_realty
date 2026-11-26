<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Fixed, Negotiable, Slightly negotiable, From, Price on request (DEC-039, DEC-051). */
class PriceDisplayOption extends Model
{
    /** Built-in options: the site and the form depend on their codes, so they can be renamed or switched off, never removed. */
    public const BUILT_IN = ['fixed', 'negotiable', 'slightly_negotiable', 'from', 'on_request'];

    protected $fillable = ['label', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['shows_price' => 'boolean', 'is_active' => 'boolean'];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order');
    }
}
