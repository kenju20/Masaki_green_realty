<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** FAQ group, e.g. "Buying in Tanzania", with an optional note (B13b, DEC-112). Hidden, never deleted while it has questions. */
class FaqGroup extends Model
{
    protected $fillable = ['name', 'note', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function faqs(): HasMany
    {
        return $this->hasMany(Faq::class)->orderBy('sort_order')->orderBy('id');
    }
}
