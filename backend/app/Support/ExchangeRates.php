<?php

namespace App\Support;

use App\Models\ExchangeRate;
use App\Models\Property;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * TZS/USD rate (B8, DEC-020, DEC-021, DEC-096). The Bank of Tanzania publishes its rates
 * only as a table on its website (no data feed), so the USD row's average ("Wastani")
 * is read from that page. A bad or unexpected page keeps the last good rate. The Super
 * admin can also enter a rate. The listing's own price and currency stay official; the
 * converted amount is only an approximation shown with the rate date.
 */
class ExchangeRates
{
    /** Sensible range for TZS per USD; anything outside is refused as a misread. */
    public const MIN_RATE = 1000;
    public const MAX_RATE = 10000;

    private static ?ExchangeRate $current = null;
    private static bool $loaded = false;

    /** The rate in use: the newest rate date; for the same date, the latest entry. */
    public static function current(): ?ExchangeRate
    {
        if (! self::$loaded) {
            self::$current = ExchangeRate::where('base', 'USD')->where('quote', 'TZS')
                ->orderByDesc('rate_date')->orderByDesc('id')->first();
            self::$loaded = true;
        }

        return self::$current;
    }

    public static function forget(): void
    {
        self::$loaded = false;
        self::$current = null;
    }

    /**
     * Approximate price in the other currency, or null (no rate, or no price shown).
     * TZS rounded to the nearest 1,000, USD to the nearest 1.
     */
    public static function approx(Property $p): ?array
    {
        $rate = self::current();
        $shows = $p->priceOption?->shows_price ?? true;
        if (! $rate || ! $shows || $p->price === null) {
            return null;
        }
        $r = (float) $rate->rate;
        [$amount, $currency] = $p->currency === 'USD'
            ? [round((float) $p->price * $r / 1000) * 1000, 'TZS']
            : [round((float) $p->price / $r), 'USD'];

        return [
            'amount' => (float) $amount,
            'currency' => $currency,
            'rate' => $r,
            'rate_date' => $rate->rate_date->toDateString(),
            'source' => $rate->source,
        ];
    }

    /** Read today's rate from the Bank of Tanzania page and save it. Throws with a clear message on failure. */
    public static function fetchFromBot(): ExchangeRate
    {
        try {
            $res = Http::timeout(config('services.bot_rates.timeout', 20))
                ->withHeaders(['User-Agent' => 'MasakiGreenRealty/1.0 (+https://masakigreenrealty.co.tz)'])
                ->get(config('services.bot_rates.url'));
        } catch (\Throwable $e) {
            Log::warning('Bank of Tanzania rate fetch failed', ['error' => $e->getMessage()]); // technical detail for the log only
            throw new RuntimeException('Could not reach the Bank of Tanzania website. It may be down, or the server may not have internet access; try again later.');
        }
        if (! $res->successful()) {
            throw new RuntimeException('The Bank of Tanzania website answered with error '.$res->status().'.');
        }
        ['rate' => $rate, 'date' => $date] = self::parse($res->body());

        // One Bank of Tanzania row per trading date: fetching again the same day updates it
        $row = ExchangeRate::where(['base' => 'USD', 'quote' => 'TZS', 'source' => 'bot'])->whereDate('rate_date', $date->toDateString())->first()
            ?? new ExchangeRate(['source' => 'bot', 'rate_date' => $date->toDateString()]);
        $row->base = 'USD';
        $row->quote = 'TZS';
        $row->rate = $rate;
        $row->fetched_at = now();
        $row->save();
        self::forget();

        return $row;
    }

    public static function saveManual(float $rate, string $date, User $by): ExchangeRate
    {
        self::assertSensible($rate);
        $row = new ExchangeRate(['rate' => $rate, 'source' => 'manual', 'rate_date' => $date]);
        $row->base = 'USD';
        $row->quote = 'TZS';
        $row->entered_by = $by->id;
        $row->save();
        self::forget();

        return $row;
    }

    /**
     * Find the USD row in the Bank of Tanzania table:
     * S/NO | Sarafu (currency) | Kununua (buying) | Kuuza (selling) | Wastani (average) | Tarehe ya biashara (trading date)
     *
     * @return array{rate: float, date: CarbonImmutable}
     */
    public static function parse(string $html): array
    {
        preg_match_all('#<tr\b[^>]*>(.*?)</tr>#is', $html, $rows);
        foreach ($rows[1] as $row) {
            preg_match_all('#<t[dh]\b[^>]*>(.*?)</t[dh]>#is', $row, $cells);
            $cells = array_map(fn ($c) => trim(html_entity_decode(strip_tags($c), ENT_QUOTES | ENT_HTML5)), $cells[1]);
            $i = array_search('USD', array_map('strtoupper', $cells), true);
            if ($i === false || ! isset($cells[$i + 4])) {
                continue;
            }
            $num = fn ($v) => is_numeric($v = str_replace([',', ' '], '', (string) $v)) ? (float) $v : null;
            [$buy, $sell, $mean] = [$num($cells[$i + 1]), $num($cells[$i + 2]), $num($cells[$i + 3])];
            $mean ??= ($buy !== null && $sell !== null) ? ($buy + $sell) / 2 : null;
            if ($mean === null) {
                throw new RuntimeException('The USD row on the Bank of Tanzania page has no usable rate.');
            }
            self::assertSensible($mean);

            return ['rate' => round($mean, 6), 'date' => self::parseDate($cells[$i + 4])];
        }

        throw new RuntimeException('No USD rate found on the Bank of Tanzania page; the page layout may have changed.');
    }

    private static function parseDate(string $text): CarbonImmutable
    {
        foreach (['d-M-y', 'd-M-Y', 'Y-m-d', 'd/m/Y'] as $format) {
            try {
                $d = CarbonImmutable::createFromFormat('!'.$format, trim($text), config('app.timezone'));
            } catch (\Throwable) {
                continue;
            }
            if ($d->isAfter(now()->addDay())) {
                throw new RuntimeException('The trading date on the Bank of Tanzania page is in the future.');
            }

            return $d;
        }

        throw new RuntimeException("Could not read the trading date \"{$text}\" on the Bank of Tanzania page.");
    }

    private static function assertSensible(float $rate): void
    {
        if ($rate < self::MIN_RATE || $rate > self::MAX_RATE) {
            throw new RuntimeException('Rate '.number_format($rate, 2).' TZS per USD is outside the sensible range ('.number_format(self::MIN_RATE).'–'.number_format(self::MAX_RATE).'), so it was not saved.');
        }
    }
}
