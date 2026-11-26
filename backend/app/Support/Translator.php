<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

/**
 * Google Cloud Translation, basic v2 REST API (B9; DEC-042, DEC-107). No package needed.
 * Switched off until GOOGLE_TRANSLATE_KEY is set and a second language is switched on.
 * The key is sent in a header, never in the address, so it can't appear in error messages.
 */
class Translator
{
    public const URL = 'https://translation.googleapis.com/language/translate/v2';

    public static function enabled(): bool
    {
        return filled(config('languages.google_key')) && Locales::others() !== [];
    }

    /**
     * @param  list<string>  $texts
     * @return list<string> translations in the same order
     */
    public static function translate(array $texts, string $target, ?string $source = null): array
    {
        if ($texts === []) {
            return [];
        }
        $key = (string) config('languages.google_key');
        try {
            $res = Http::timeout(config('languages.google_timeout', 20))
                ->withHeaders(['X-Goog-Api-Key' => $key])
                ->asJson()
                ->post(self::URL, ['q' => array_values($texts), 'target' => $target, 'source' => $source ?? Locales::default(), 'format' => 'text']);
        } catch (Throwable $e) {
            throw new RuntimeException('Google Translate could not be reached: '.self::clean($e->getMessage(), $key));
        }
        if (! $res->successful()) {
            throw new RuntimeException('Google Translate refused the request (HTTP '.$res->status().'): '.self::clean((string) $res->json('error.message', ''), $key));
        }
        $out = array_map(fn ($t) => html_entity_decode((string) ($t['translatedText'] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'), $res->json('data.translations', []));
        if (count($out) !== count($texts)) {
            throw new RuntimeException('Google Translate returned an unexpected answer.');
        }

        return $out;
    }

    private static function clean(string $message, string $key): string
    {
        return mb_strimwidth($key !== '' ? str_replace($key, '***', $message) : $message, 0, 200, '…');
    }
}
