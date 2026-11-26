<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Turns an uploaded photo into WebP copies with PHP's GD (B6, DEC-078; no new packages).
 * Each size is a width (never enlarged), saved as <name>-<width>.webp on the uploads disk;
 * every size is always written so the website can rely on both files existing. Phone
 * photos are turned the right way up (EXIF) when the exif extension is available.
 * No watermark (DEC-030).
 */
class ImageProcessor
{
    /** Listing photos: same sizes as the current site (srcset 800w, 1600w). */
    public const LISTING_SIZES = [800, 1600];

    /** Agent photos (B4, K-009). */
    public const AGENT_SIZES = [400, 800];

    /** Refuse images bigger than this (≈ 40 megapixels) so decoding stays within memory_limit. */
    public const MAX_PIXELS = 40_000_000;

    private const QUALITY = 72;

    /**
     * @return array{path: string, width: int, height: int} path of the largest copy and its size
     */
    public static function store(string $sourceFile, string $dir, array $sizes, ?string $name = null, string $field = 'photo'): array
    {
        $info = @getimagesize($sourceFile);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw ValidationException::withMessages([$field => 'This file is not a JPG, PNG or WebP photo.']);
        }
        if ($info[0] * $info[1] > self::MAX_PIXELS) {
            throw ValidationException::withMessages([$field => 'This photo is too large (over 40 megapixels). Please use a smaller copy.']);
        }

        $src = @imagecreatefromstring((string) file_get_contents($sourceFile));
        if (! $src) {
            throw ValidationException::withMessages([$field => 'This photo could not be read. Please try another file.']);
        }
        if ($info[2] === IMAGETYPE_JPEG) {
            $src = self::orient($src, $sourceFile);
        }
        imagepalettetotruecolor($src);
        $w = imagesx($src);
        $h = imagesy($src);

        $name ??= Str::lower(Str::random(20));
        $sizes = array_values($sizes);
        sort($sizes);
        $result = null;
        foreach ($sizes as $width) {
            $tw = min($width, $w); // never enlarge
            $th = max(1, (int) round($h * $tw / $w));
            $img = $tw === $w ? $src : imagescale($src, $tw, $th, IMG_BICUBIC);
            imagealphablending($img, false);
            imagesavealpha($img, true);
            ob_start();
            imagewebp($img, null, self::QUALITY);
            $bytes = ob_get_clean();
            $path = trim($dir, '/')."/{$name}-{$width}.webp";
            Storage::disk('uploads')->put($path, $bytes);
            if ($img !== $src) {
                imagedestroy($img);
            }
            $result = ['path' => $path, 'width' => $tw, 'height' => $th];
        }
        imagedestroy($src);

        return $result;
    }

    /** Delete every size of a photo saved by store() (given the path of any one size). */
    public static function delete(?string $path, array $sizes): void
    {
        if (! $path) {
            return;
        }
        $disk = Storage::disk('uploads');
        if (preg_match('/^(.*)-\d+\.webp$/', $path, $m)) {
            $disk->delete(array_map(fn ($s) => "{$m[1]}-{$s}.webp", $sizes));
        } else {
            $disk->delete($path); // older upload stored as-is
        }
    }

    /** Path of another size of the same photo, e.g. the 800 px copy of a 1600 px path. */
    public static function sizePath(string $path, int $width): string
    {
        return preg_replace('/-\d+\.webp$/', "-{$width}.webp", $path);
    }

    private static function orient(\GdImage $img, string $file): \GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $img;
        }
        $o = (int) (@exif_read_data($file)['Orientation'] ?? 1);
        $rotated = match ($o) {
            3 => imagerotate($img, 180, 0),
            6 => imagerotate($img, -90, 0),
            8 => imagerotate($img, 90, 0),
            default => $img,
        };
        if ($o === 2 || $o === 4) {
            imageflip($rotated, $o === 2 ? IMG_FLIP_HORIZONTAL : IMG_FLIP_VERTICAL);
        }

        return $rotated;
    }
}
