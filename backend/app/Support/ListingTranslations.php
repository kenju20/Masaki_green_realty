<?php

namespace App\Support;

use App\Models\Property;
use App\Models\PropertyTranslation;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Machine translation of listing text (B9; DEC-042, DEC-107). When the English text is saved,
 * old machine translations are removed (the site shows English until the new ones arrive) and
 * new ones are made after the page has been sent. Anything missing is filled by the schedule
 * (`translations:fill`), which also covers Google being unreachable and newly added languages.
 * Translations edited by a person (is_machine_translated = false) are never overwritten.
 */
class ListingTranslations
{
    /** @var array<int, true> */
    private static array $waiting = [];

    public static function englishChanged(Property $property): void
    {
        if (! Translator::enabled()) {
            return; // English only, or no key: nothing changes (DEC-063)
        }
        $property->translations()->where('locale', '!=', Locales::default())->where('is_machine_translated', true)->delete();
        if (isset(self::$waiting[$property->id])) {
            return;
        }
        self::$waiting[$property->id] = true;
        app()->terminating(function () use ($property) {
            unset(self::$waiting[$property->id]);
            self::translateMissing($property->fresh('translations'));
        });
    }

    /** Translate the listing into each switched-on language it lacks. Returns how many were made. */
    public static function translateMissing(?Property $property): int
    {
        if (! $property || ! Translator::enabled()) {
            return 0;
        }
        $en = $property->translations->firstWhere('locale', Locales::default());
        if (! $en) {
            return 0;
        }
        $made = 0;
        foreach (Locales::others() as $locale) {
            if ($property->translations->firstWhere('locale', $locale)) {
                continue;
            }
            try {
                $property->translations()->create(['locale' => $locale, 'is_machine_translated' => true] + self::translateText($en, $locale));
                $made++;
            } catch (Throwable $e) {
                Log::warning("Listing {$property->reference} not translated to {$locale}; will retry", ['error' => $e->getMessage()]);
            }
        }

        return $made;
    }

    private static function translateText(PropertyTranslation $en, string $locale): array
    {
        $highlights = array_values(array_filter((array) ($en->highlights ?? []), 'filled'));
        $fields = array_filter(['title' => $en->title, 'short_description' => $en->short_description, 'description' => $en->description], 'filled');
        $out = Translator::translate([...array_values($fields), ...$highlights], $locale);

        $result = array_combine(array_keys($fields), array_slice($out, 0, count($fields)));

        return [
            'title' => mb_substr($result['title'] ?? $en->title, 0, 200),
            'short_description' => isset($result['short_description']) ? mb_substr($result['short_description'], 0, 400) : null,
            'description' => $result['description'] ?? null,
            'highlights' => array_slice($out, count($fields)),
        ];
    }
}
