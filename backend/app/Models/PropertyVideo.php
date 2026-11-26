<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** A listing video, stored as uploaded (DEC-034; no FFmpeg). Limits: DEC-093. */
class PropertyVideo extends Model
{
    public const MAX_PER_LISTING = 3;

    public const MAX_KB = 102400; // 100 MB

    public const MIMES = ['video/mp4', 'video/webm', 'video/quicktime'];

    protected $fillable = ['caption'];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function url(): string
    {
        return Storage::disk('uploads')->url($this->path);
    }

    public function deleteFiles(): void
    {
        Storage::disk('uploads')->delete($this->path);
    }
}
