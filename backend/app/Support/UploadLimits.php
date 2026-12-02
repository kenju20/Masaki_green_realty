<?php

namespace App\Support;

use App\Http\Controllers\ListingMediaController;
use App\Models\PropertyVideo;

/**
 * Upload size limits for listing photos and videos (DEC-093, DEC-125).
 *
 * The website's own limits are 15 MB per photo and 100 MB per video. The hosting's PHP settings
 * (`upload_max_filesize`, `post_max_size`, DEPLOYMENT §2.1) can be lower; then the lower number
 * is the real limit, so the forms, the browser check and the server messages all use it.
 */
class UploadLimits
{
    /** Bytes from a php.ini size such as "128M", "2G" or "512K"; 0 or less means no limit. */
    public static function iniBytes(string|false|null $value): int
    {
        $v = trim((string) $value);
        if ($v === '') {
            return 0;
        }
        $n = (float) $v;

        return (int) match (strtoupper(substr($v, -1))) {
            'G' => $n * 1024 ** 3,
            'M' => $n * 1024 ** 2,
            'K' => $n * 1024,
            default => $n,
        };
    }

    /** The largest single file PHP on this server accepts, in bytes (0 = no PHP limit). */
    public static function serverFileBytes(): int
    {
        $limits = array_filter([self::iniBytes(ini_get('upload_max_filesize')), self::iniBytes(ini_get('post_max_size'))], fn ($b) => $b > 0);

        return $limits ? min($limits) : 0;
    }

    /** The largest whole upload (all files of one form together) PHP accepts, in bytes (0 = no limit). */
    public static function serverPostBytes(): int
    {
        return max(0, self::iniBytes(ini_get('post_max_size')));
    }

    public static function photoBytes(): int
    {
        return self::effective(ListingMediaController::MAX_PHOTO_KB * 1024);
    }

    public static function videoBytes(): int
    {
        return self::effective(PropertyVideo::MAX_KB * 1024);
    }

    /** True when the hosting's PHP limit is lower than the website's own limit for that kind. */
    public static function serverIsLower(string $kind): bool
    {
        $own = ($kind === 'video' ? PropertyVideo::MAX_KB : ListingMediaController::MAX_PHOTO_KB) * 1024;

        return self::effective($own) < $own;
    }

    /** "15 MB", "100 MB", "1.5 MB" */
    public static function mb(int $bytes): string
    {
        $mb = $bytes / 1048576;

        return (floor($mb) == $mb ? number_format($mb) : number_format($mb, 1)).' MB';
    }

    private static function effective(int $own): int
    {
        $server = self::serverFileBytes();

        return $server > 0 ? min($own, $server) : $own;
    }
}
