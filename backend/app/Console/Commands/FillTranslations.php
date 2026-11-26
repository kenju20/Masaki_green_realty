<?php

namespace App\Console\Commands;

use App\Models\Property;
use App\Support\ListingTranslations;
use App\Support\Locales;
use App\Support\Translator;
use Illuminate\Console\Command;

/**
 * Translates listings that lack a switched-on language (B9, DEC-107): retries after Google errors
 * and fills in existing listings when a language is added. Hourly by the schedule; does nothing
 * while the site is English only or has no Google key.
 */
class FillTranslations extends Command
{
    protected $signature = 'translations:fill {--limit=50 : Most listings to translate in one run}';

    protected $description = 'Machine-translate listings that are missing a switched-on language';

    public function handle(): int
    {
        if (! Translator::enabled()) {
            $this->info('Machine translation is off (English only, or no GOOGLE_TRANSLATE_KEY).');

            return self::SUCCESS;
        }
        $others = Locales::others();
        $made = 0;
        Property::query()
            ->whereHas('translations', fn ($t) => $t->where('locale', Locales::default()))
            ->where(function ($q) use ($others) {
                foreach ($others as $locale) {
                    $q->orWhereDoesntHave('translations', fn ($t) => $t->where('locale', $locale));
                }
            })
            ->with('translations')->orderBy('id')->limit((int) $this->option('limit'))->get()
            ->each(function (Property $p) use (&$made) {
                $made += ListingTranslations::translateMissing($p);
            });
        $this->info("Made {$made} translation(s).");

        return self::SUCCESS;
    }
}
