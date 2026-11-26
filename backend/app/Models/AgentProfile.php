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

    /** The details the public may see, as the admin allows (DEC-019, DEC-086). Used by the API (B4, B7). */
    public function publicData(): array
    {
        $show = $this->user?->agentDisplay ?? new AgentDisplaySetting;

        return [
            'slug' => $this->slug,
            'name' => $show->show_name ? $this->display_name : 'Masaki Green Realty agent',
            'photo_url' => $show->show_photo ? $this->photoUrl() : null,
            'bio' => $show->show_bio ? $this->bio : null,
            'phone' => $show->show_phone ? $this->phone : null,
            'email' => $show->show_email ? $this->user?->email : null,
            'areas' => $this->areas,
            'specialty' => $this->specialty,
        ];
    }
}
