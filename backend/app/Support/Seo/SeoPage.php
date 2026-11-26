<?php

namespace App\Support\Seo;

/** What Laravel tells search engines about one page (B14; DEC-031, DEC-116). */
class SeoPage
{
    /** @param list<array> $jsonLd */
    public function __construct(
        public string $title,
        public ?string $description = null,
        public ?string $canonical = null,
        public ?string $image = null,
        public ?string $imageAlt = null,
        public string $type = 'website',
        public bool $index = true,
        public array $jsonLd = [],
        public ?string $html = null,   // readable page content for crawlers that don't run page code
        public int $status = 200,
    ) {}
}
