<?php

namespace App\Models;

use App\Support\ImageProcessor;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** A listing photo (B6). `path` is the 1600 px WebP; the 800 px copy sits next to it. */
class PropertyImage extends Model
{
    public const MAX_PER_LISTING = 30;

    protected $fillable = ['caption', 'alt'];

    protected function casts(): array
    {
        return ['is_cover' => 'boolean'];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function url(int $width = 1600): string
    {
        return Storage::disk('uploads')->url(ImageProcessor::sizePath($this->path, $width));
    }

    public function deleteFiles(): void
    {
        ImageProcessor::delete($this->path, ImageProcessor::LISTING_SIZES);
    }
}
