<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Region / city / area (B5). Switched off instead of deleted. Staff can type a new one on the
 * listing form (B21, DEC-124): an agent's addition stays unreviewed until an admin approves,
 * renames or merges it; an admin's goes live at once. Helpers: App\Support\Locations.
 */
class Location extends Model
{
    protected $fillable = ['region', 'city', 'area', 'slug', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'is_reviewed' => 'boolean'];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('region')->orderBy('city')->orderBy('area');
    }

    /** Locations this person may choose on the listing form: admins all active ones; agents reviewed ones plus their own. */
    public function scopeChoosableBy(Builder $q, User $user): Builder
    {
        $q->where('is_active', true);
        if (! $user->isAdmin()) {
            $q->where(fn ($w) => $w->where('is_reviewed', true)->orWhere('created_by', $user->id));
        }

        return $q;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    public function label(): string
    {
        return $this->area.', '.($this->city === $this->region ? $this->city : $this->city.', '.$this->region);
    }
}
