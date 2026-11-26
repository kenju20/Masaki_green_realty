<?php

namespace App\Support\Seo;

use App\Models\BlogPost;
use App\Models\Property;

/**
 * The advisory SEO checklist on the admin listing and article forms (B14, DEC-116).
 * It gives advice and a score only: it never stops anything being saved or published.
 */
class SeoCheck
{
    /** @return array{score:int, checks:list<array{ok:bool, label:string, tip:string}>} */
    public static function property(Property $p): array
    {
        $p->loadMissing(['images', 'location']);
        $t = $p->text();
        $title = $p->meta_title ?: ($t?->title ?? '');
        $summary = $p->meta_description ?: ($t?->short_description ?? '');
        $cover = $p->images->firstWhere('is_cover', true) ?? $p->images->first();

        return self::result([
            self::length('Search title', $title, 20, 70),
            self::length('Search description', $summary, 70, 160, 'the short description'),
            [mb_strlen(trim(strip_tags($t?->description ?? ''))) >= 300, 'Full description', 'Write at least a few sentences (300 characters or more) about the property, the rooms and the area.'],
            [$p->images->count() >= 5, 'Photos', 'Add at least 5 photos ('.$p->images->count().' now). Listings with more photos get more clicks.'],
            [(bool) ($cover && trim((string) $cover->alt) !== ''), 'Cover photo description', 'Describe the cover photo in a few words (its "alt" text). Search engines and screen readers use it.'],
            [(bool) $p->location?->area, 'Area', 'Choose the area, so the listing shows up for searches like "house for rent in Masaki".'],
        ]);
    }

    /** @return array{score:int, checks:list<array{ok:bool, label:string, tip:string}>} */
    public static function article(BlogPost $post): array
    {
        $post->loadMissing('tags');
        $words = str_word_count(strip_tags((string) $post->body));

        return self::result([
            self::length('Search title', (string) ($post->meta_title ?: $post->title), 20, 70),
            self::length('Search description', (string) ($post->meta_description ?: $post->summary), 70, 160, 'the summary'),
            [$words >= 300, 'Article length', "Aim for at least 300 words ({$words} now). Longer, useful articles rank better."],
            [(bool) preg_match('/^##\s+\S/m', (string) $post->body), 'Headings', 'Break the article up with headings (a line starting with ## ).'],
            [(bool) $post->cover_path, 'Cover photo', 'Add a cover photo: it is shown when the article is shared on social media.'],
            [(bool) $post->blog_category_id && $post->tags->isNotEmpty(), 'Category and tags', 'Choose a category and add a few tags.'],
        ]);
    }

    private static function length(string $label, string $text, int $min, int $max, ?string $fallback = null): array
    {
        $n = mb_strlen(trim($text));
        $where = $fallback ? " (or {$fallback}, which is used when it is empty)" : '';

        return [$n >= $min && $n <= $max, $label, $n === 0
            ? "Write the {$label}{$where}: {$min} to {$max} characters."
            : "Keep the {$label}{$where} between {$min} and {$max} characters ({$n} now). Longer text is cut off in search results."];
    }

    private static function result(array $rows): array
    {
        $checks = array_map(fn ($r) => ['ok' => (bool) $r[0], 'label' => $r[1], 'tip' => $r[2]], $rows);

        return ['score' => (int) round(100 * count(array_filter($checks, fn ($c) => $c['ok'])) / count($checks)), 'checks' => $checks];
    }
}
