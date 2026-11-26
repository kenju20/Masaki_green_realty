<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** An approved agent's public details (B4). What shows is set in AgentDisplaySetting (DEC-019). */
class AgentProfile extends Model
{
    protected $fillable = ['display_name', 'phone', 'photo_path', 'bio', 'areas', 'specialty'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('uploads')->url($this->photo_path) : null;
    }

    /** A unique address part from the name, e.g. "joy-massawe", "joy-massawe-2". */
    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'agent';
        $slug = $base;
        for ($i = 2; static::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
