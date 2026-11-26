<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Page text in one language (B13b). */
class PageTranslation extends Model
{
    protected $fillable = ['locale', 'title', 'content', 'meta_title', 'meta_description', 'is_machine_translated'];

    protected function casts(): array
    {
        return ['content' => 'array', 'is_machine_translated' => 'boolean'];
    }
}
