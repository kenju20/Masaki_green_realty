<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Listing text per language (DEC-040). English only at launch (DEC-063). */
class PropertyTranslation extends Model
{
    protected $fillable = ['locale', 'title', 'short_description', 'description', 'highlights', 'is_machine_translated'];

    protected function casts(): array
    {
        return ['highlights' => 'array', 'is_machine_translated' => 'boolean'];
    }
}
