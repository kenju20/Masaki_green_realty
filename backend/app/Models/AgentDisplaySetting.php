<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Which of an agent's details show on the website, set by an admin per agent (DEC-019, DEC-086).
 * New agents: name, photo and bio shown; phone and email hidden (database defaults).
 */
class AgentDisplaySetting extends Model
{
    public const FIELDS = ['show_name' => 'Name', 'show_photo' => 'Photo', 'show_bio' => 'Bio', 'show_phone' => 'Phone', 'show_email' => 'Email'];

    protected $fillable = ['show_name', 'show_photo', 'show_bio', 'show_phone', 'show_email'];

    protected $attributes = ['show_name' => true, 'show_photo' => true, 'show_bio' => true, 'show_phone' => false, 'show_email' => false];

    protected function casts(): array
    {
        return array_fill_keys(array_keys(self::FIELDS), 'boolean');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
