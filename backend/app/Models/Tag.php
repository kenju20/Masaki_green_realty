<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/** Insights tag (B13a). Created from the article form's comma-separated tags. */
class Tag extends Model
{
    protected $fillable = ['name', 'slug'];

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(BlogPost::class, 'post_tag');
    }

    /** @param  list<string>  $names  @return list<int> */
    public static function idsFor(array $names): array
    {
        return collect($names)->map(fn ($n) => trim(preg_replace('/\s+/', ' ', $n)))->filter(fn ($n) => $n !== '' && Str::slug($n) !== '')
            ->unique(fn ($n) => Str::slug($n))->take(10)
            ->map(fn ($n) => self::firstOrCreate(['slug' => Str::slug($n)], ['name' => mb_substr($n, 0, 60)])->id)
            ->values()->all();
    }
}
