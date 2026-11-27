<?php

namespace App\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Fallbacks for when cron isn't running (B12, DEC-106). Called when a staff member opens their
 * dashboard, and after emails are queued. With cron running, the schedule does all of this.
 */
class Maintenance
{
    private const CLEANUP_KEY = 'mgr.cleanup.last_day';

    private static bool $flushQueued = false;

    /** Staff dashboard: send waiting emails and run the daily clean-up if it's due. */
    public static function catchUp(): void
    {
        if (CronStatus::running()) {
            return;
        }
        self::sendWaitingEmailsLater();
        if (Translator::enabled() && Cache::add('mgr.translations.fill_hour', true, now()->addHour())) {
            self::run('translations:fill', ['--limit' => 10]); // no cron: hourly at most (B9)
        }
        if (Cache::get(self::CLEANUP_KEY) !== today()->toDateString()) {
            self::run('applications:clean');
            self::run('brochures:clean'); // B16
            self::run('privacy:clean'); // B18
            Cache::put(self::CLEANUP_KEY, today()->toDateString(), now()->addDays(2));
        }
    }

    /** Called by the schedule's daily clean-up, so the dashboard fallback doesn't repeat it. */
    public static function markCleanupDone(): void
    {
        Cache::put(self::CLEANUP_KEY, today()->toDateString(), now()->addDays(2));
    }

    /**
     * Without cron, send queued emails at the end of this request, after the page has been
     * sent to the browser, so nobody waits for the mail server. Failures retry next time.
     */
    public static function sendWaitingEmailsLater(): void
    {
        if (self::$flushQueued || CronStatus::running() || config('queue.default') !== 'database') {
            return;
        }
        self::$flushQueued = true;
        app()->terminating(function () {
            self::$flushQueued = false;
            if (DB::table('jobs')->where('available_at', '<=', now()->getTimestamp())->exists()) {
                self::run('queue:work', ['--stop-when-empty' => true, '--max-time' => 25, '--tries' => 3]);
            }
        });
    }

    private static function run(string $command, array $args = []): void
    {
        try {
            Artisan::call($command, $args);
        } catch (Throwable $e) {
            Log::error("Fallback job failed: {$command}", ['error' => $e->getMessage()]);
        }
    }
}
