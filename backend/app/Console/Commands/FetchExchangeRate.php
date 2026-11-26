<?php

namespace App\Console\Commands;

use App\Support\ExchangeRates;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

/**
 * Reads today's TZS/USD rate from the Bank of Tanzania (B8). Scheduled daily at 09:00 East Africa Time;
 * `--retry` runs at 12:00 and only tries again if the 09:00 run failed today (B12).
 */
class FetchExchangeRate extends Command
{
    protected $signature = 'rates:fetch {--retry : Only fetch if today\'s earlier attempt failed}';

    public const FAILED_KEY = 'mgr.rates.failed_on';

    protected $description = 'Fetch the TZS per USD rate from the Bank of Tanzania';

    public function handle(): int
    {
        if ($this->option('retry') && Cache::get(self::FAILED_KEY) !== today()->toDateString()) {
            $this->info('Nothing to retry: today\'s update did not fail.');

            return self::SUCCESS;
        }
        try {
            $r = ExchangeRates::fetchFromBot();
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());
            report($e);
            Cache::put(self::FAILED_KEY, today()->toDateString(), now()->addDay());

            return self::FAILURE;
        }
        Cache::forget(self::FAILED_KEY);
        $this->info('USD 1 = TZS '.number_format((float) $r->rate, 4).' ('.$r->rate_date->toDateString().')');

        return self::SUCCESS;
    }
}
