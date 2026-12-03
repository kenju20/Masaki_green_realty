<?php

namespace App\Support;

use App\Http\Controllers\ListingMediaController;
use App\Models\PropertyVideo;

/**
 * Upload size limits for listing photos and videos (B22, DEC-093, DEC-125).
 *
 * The website's own limits are 15 MB per photo and 100 MB per video. The hosting's PHP settings
 * (`upload_max_filesize`, `post_max_size`, DEPLOYMENT §2.1) can be lower; then the lower number
 * is the real limit, so the form's help text, the browser check and the server's messages all use it.
 */
class UploadLimits
{
    /** Tests only: PHP settings to use instead of the real ones, e.g. ['upload_max_filesize' => '2M']. */
    public static ?array $fakeIni = null;

    private static function ini(string $key): string|false
    {
        return self::$fakeIni[$key] ?? ini_get($key);
    }

    /** Bytes from a php.ini size such as "128M", "2G", "512K" or "1048576"; 0 means no limit. */
    public static function iniBytes(string|false|null $value): int
    {
        $v = trim((string) $value);
        if ($v === '') {
            return 0;
        }
        $n = (float) $v;
        $bytes = match (strtoupper(substr($v, -1))) {
            'G' => $n * 1024 ** 3,
            'M' => $n * 1024 ** 2,
            'K' => $n * 1024,
            default => $n,
        };

        return max(0, (int) $bytes);
    }

    /** The largest single file PHP on this server accepts, in bytes (0 = no PHP limit). */
    public static function serverFileBytes(): int
    {
        $limits = array_filter([self::iniBytes(self::ini('upload_max_filesize')), self::serverPostBytes()]);

        return $limits ? min($limits) : 0;
    }

    /** The largest whole upload (every file of one form together) PHP accepts, in bytes (0 = no limit). */
    public static function serverPostBytes(): int
    {
        return self::iniBytes(self::ini('post_max_size'));
    }

    /** The website's own limit for 'photo' or 'video', in bytes. */
    public static function ownBytes(string $kind): int
    {
        return ($kind === 'video' ? PropertyVideo::MAX_KB : ListingMediaController::MAX_PHOTO_KB) * 1024;
    }

    /** The real limit per file for 'photo' or 'video': the lower of the website's and PHP's. */
    public static function bytes(string $kind): int
    {
        $own = self::ownBytes($kind);
        $server = self::serverFileBytes();

        return $server > 0 ? min($own, $server) : $own;
    }

    /** True when the hosting's PHP limit is lower than the website's own limit. */
    public static function serverIsLower(string $kind): bool
    {
        return self::bytes($kind) < self::ownBytes($kind);
    }

    /** "15 MB", "100 MB", "1.5 MB", "512 KB" */
    public static function mb(int $bytes): string
    {
        if ($bytes > 0 && $bytes < 1048576) {
            return max(1, (int) round($bytes / 1024)).' KB';
        }
        $mb = $bytes / 1048576;

        return (floor($mb) == $mb ? number_format($mb) : number_format($mb, 1)).' MB';
    }
}
