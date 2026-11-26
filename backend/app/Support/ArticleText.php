<?php

namespace App\Support;

/**
 * The simple article editor (B13a, DEC-110): plain text where "## " starts a heading, "- " a bullet
 * point, and a blank line a new paragraph. Turned into the same blocks the website's articles use
 * ({h}, {p}, {list}). No HTML is ever interpreted: the website shows every block as text.
 */
class ArticleText
{
    /** @return list<array{h?: string, p?: string, list?: list<string>}> */
    public static function toBlocks(?string $text): array
    {
        $blocks = [];
        $para = [];
        $list = [];
        $flushPara = function () use (&$para, &$blocks) {
            if ($para) {
                $blocks[] = ['p' => implode(' ', $para)];
                $para = [];
            }
        };
        $flushList = function () use (&$list, &$blocks) {
            if ($list) {
                $blocks[] = ['list' => $list];
                $list = [];
            }
        };
        foreach (preg_split('/\R/u', (string) $text) as $raw) {
            $line = trim($raw);
            if ($line === '') {
                $flushPara();
                $flushList();
            } elseif (preg_match('/^#{2,3}\s+(.+)$/u', $line, $m)) {
                $flushPara();
                $flushList();
                $blocks[] = ['h' => trim($m[1])];
            } elseif (preg_match('/^[-*•]\s+(.+)$/u', $line, $m)) {
                $flushPara();
                $list[] = trim($m[1]);
            } else {
                $flushList();
                $para[] = $line;
            }
        }
        $flushPara();
        $flushList();

        return $blocks;
    }

    /** Blocks back to editor text (used to import the current articles). */
    public static function fromBlocks(array $blocks): string
    {
        return implode("\n\n", array_map(fn ($b) => match (true) {
            isset($b['h']) => '## '.$b['h'],
            isset($b['list']) => implode("\n", array_map(fn ($i) => '- '.$i, $b['list'])),
            default => (string) ($b['p'] ?? ''),
        }, $blocks));
    }

    /** About 200 words a minute, at least 1. */
    public static function readMinutes(?string $text): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags((string) $text)) / 200));
    }
}
