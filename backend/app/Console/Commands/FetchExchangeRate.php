<?php

namespace App\Console\Commands;

use App\Support\ExchangeRates;
use Illuminate\Console\Command;
use RuntimeException;

/** Reads today's TZS/USD rate from the Bank of Tanzania (B8). Scheduled daily in B12. */
class FetchExchangeRate extends Command
{
    protected $signature = 'rates:fetch';

    protected $description = 'Fetch the TZS per USD rate from the Bank of Tanzania';

    public function handle(): int
    {
        try {
            $r = ExchangeRates::fetchFromBot();
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());
            report($e);

            return self::FAILURE;
        }
        $this->info('USD 1 = TZS '.number_format((float) $r->rate, 4).' ('.$r->rate_date->toDateString().')');

        return self::SUCCESS;
    }
}
