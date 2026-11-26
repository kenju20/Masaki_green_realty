<?php

namespace App\Notifications\Concerns;

use Illuminate\Bus\Queueable;

/**
 * Website emails go through the queue (B12, DEC-106): sent by the schedule every 5 minutes when cron
 * runs, otherwise straight after the page (App\Support\Maintenance). 3 tries, about 1, 5 and 15 minutes
 * apart; then they appear under Super admin > Email > Failed emails with "Try again".
 */
trait RetriesEmail
{
    use Queueable;

    public int $tries = 3;

    public function backoff(): array
    {
        return [60, 300, 900];
    }
}
