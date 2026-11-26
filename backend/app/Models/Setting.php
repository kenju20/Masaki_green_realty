<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Site settings, Super admin only (DEC-028; B13c, DEC-113). Read through a cache that is cleared
 * on every save. No passwords or keys here: those live only in .env.
 */
class Setting extends Model
{
    public const CACHE_KEY = 'mgr.settings';

    protected $fillable = ['key', 'value', 'type'];

    /** Setting key → config('company.*') key used by emails and pages. */
    public const COMPANY_MAP = [
        'site_name' => 'name', 'legal_name' => 'legal_name', 'tagline' => 'tagline', 'phone' => 'phone',
        'whatsapp_number' => 'whatsapp', 'public_email' => 'email', 'legal_email' => 'legal_email', 'address' => 'address',
        'social_links' => 'social',
    ];

    /** @return array<string, mixed> all settings, decoded */
    public static function values(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => self::query()->get()
            ->mapWithKeys(fn (self $s) => [$s->key => $s->type === 'json' ? json_decode((string) $s->value, true) : $s->value])->all());
    }

    public static function put(string $key, mixed $value, string $type = 'string'): void
    {
        self::updateOrCreate(['key' => $key], ['value' => $type === 'json' ? json_encode($value, JSON_UNESCAPED_SLASHES) : $value, 'type' => $type]);
        Cache::forget(self::CACHE_KEY);
    }

    /** Copy saved settings over config('company.*'); the built-in values stay as the fallback. */
    public static function applyToConfig(): void
    {
        try {
            $values = self::values();
        } catch (Throwable) {
            return; // e.g. before the database is installed
        }
        foreach (self::COMPANY_MAP as $setting => $configKey) {
            if (filled($values[$setting] ?? null)) {
                config(["company.{$configKey}" => $values[$setting]]);
            }
        }
    }
}
