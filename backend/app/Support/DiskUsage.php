<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/** How much space uploads take on the hosting (B6), shown to the Super admin. */
class DiskUsage
{
    /** @return array{photos: int, videos: int, agents: int, other: int, total: int, files: int} bytes */
    public static function summary(): array
    {
        $disk = Storage::disk('uploads');
        $sum = ['photos' => 0, 'videos' => 0, 'agents' => 0, 'other' => 0, 'files' => 0];
        foreach ($disk->allFiles() as $file) {
            if (str_starts_with(basename($file), '.')) {
                continue;
            }
            $size = $disk->size($file);
            $key = match (true) {
                str_starts_with($file, 'properties/') && str_contains($file, '/videos/') => 'videos',
                str_starts_with($file, 'properties/') => 'photos',
                str_starts_with($file, 'agents/') => 'agents',
                default => 'other',
            };
            $sum[$key] += $size;
            $sum['files']++;
        }
        $sum['total'] = $sum['photos'] + $sum['videos'] + $sum['agents'] + $sum['other'];

        return $sum;
    }

    public static function human(int $bytes): string
    {
        return $bytes >= 1073741824 ? number_format($bytes / 1073741824, 2).' GB'
            : ($bytes >= 1048576 ? number_format($bytes / 1048576, 1).' MB' : number_format($bytes / 1024).' KB');
    }
}
