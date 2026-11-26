<?php

namespace App\Support;

use Illuminate\Http\Request;

/** Which languages are switched on, and which one a request wants (B9, DEC-107). */
class Locales
{
    public static function default(): string
    {
        return config('languages.default', 'en');
    }

    /** @return list<string> */
    public static function active(): array
    {
        $names = config('languages.names', []);

        return array_values(array_filter(config('languages.active', ['en']), fn ($c) => isset($names[$c])));
    }

    /** @return list<string> active languages other than English */
    public static function others(): array
    {
        return array_values(array_diff(self::active(), [self::default()]));
    }

    public static function isActive(?string $code): bool
    {
        return $code !== null && in_array($code, self::active(), true);
    }

    /** API: ?lang=sw, otherwise English. Unknown or switched-off languages fall back to English. */
    public static function fromRequest(Request $request): string
    {
        $lang = strtolower((string) $request->query('lang', ''));

        return self::isActive($lang) ? $lang : self::default();
    }

    /** Address prefix: none for English, "/sw" for Swahili (DEC-107). */
    public static function prefix(string $code): string
    {
        return $code === self::default() ? '' : '/'.$code;
    }

    /** For the website's language switcher; it stays hidden while there is one language. */
    public static function forSwitcher(): array
    {
        $names = config('languages.names');

        return [
            'default' => self::default(),
            'languages' => array_map(fn ($c) => ['code' => $c, 'name' => $names[$c][0], 'native' => $names[$c][1], 'prefix' => self::prefix($c)], self::active()),
            'show_switcher' => count(self::active()) > 1,
        ];
    }
}
