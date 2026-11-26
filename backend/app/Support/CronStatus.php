<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Is the cPanel cron job running the schedule? (B12, DEC-106). Each schedule run records the time;
 * if there's no run in the last 15 minutes the site uses its fallbacks (emails sent straight away,
 * daily clean-up when staff open their dashboard). The cron line runs every 5 minutes (DEPLOYMENT.md §2.8).
 */
class CronStatus
{
    private const KEY = 'mgr.schedule.last_run';

    public static function touch(): void
    {
        Cache::forever(self::KEY, now()->getTimestamp());
    }

    public static function lastRun(): ?Carbon
    {
        $ts = Cache::get(self::KEY);

        return $ts ? Carbon::createFromTimestamp($ts) : null;
    }

    public static function running(): bool
    {
        $last = self::lastRun();

        return $last !== null && $last->gt(now()->subMinutes(15));
    }
}
