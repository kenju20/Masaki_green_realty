<?php

namespace App\Models;

use App\Support\ListingTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Listing text per language (DEC-040). English only at launch (DEC-063); other languages machine-translated (B9, DEC-107). */
class PropertyTranslation extends Model
{
    protected $fillable = ['locale', 'title', 'short_description', 'description', 'highlights', 'is_machine_translated'];

    protected function casts(): array
    {
        return ['highlights' => 'array', 'is_machine_translated' => 'boolean'];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    protected static function booted(): void
    {
        // English text saved: refresh the machine translations (does nothing while English only)
        static::saved(function (self $t) {
            if ($t->locale === Property::LOCALE && ($t->wasRecentlyCreated || $t->wasChanged(['title', 'short_description', 'description', 'highlights']))) {
                ListingTranslations::englishChanged($t->property);
            }
        });
    }
}
