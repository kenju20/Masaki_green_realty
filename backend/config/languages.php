<?php

/*
| Languages (B9; DEC-040, DEC-042, DEC-063, DEC-107). The site launches in English only.
| To add a language later (DEPLOYMENT.md "Adding a language"): translate the interface text,
| add its code to SITE_LANGUAGES in .env (e.g. "en,sw"), and set GOOGLE_TRANSLATE_KEY so listing
| text is translated automatically. English keeps today's addresses; other languages get a prefix
| such as /sw/properties.
*/
return [
    'default' => 'en',

    // Switched-on languages, from .env. English is always included.
    'active' => array_values(array_unique(array_merge(['en'], array_filter(array_map('trim',
        explode(',', strtolower((string) env('SITE_LANGUAGES', 'en')))))))),

    // Names of languages that can be switched on (code => [English name, own name])
    'names' => [
        'en' => ['English', 'English'],
        'sw' => ['Swahili', 'Kiswahili'],
        'fr' => ['French', 'Français'],
        'ar' => ['Arabic', 'العربية'],
        'zh' => ['Chinese', '中文'],
    ],

    // Google Cloud Translation (DEC-042). Empty = machine translation switched off.
    'google_key' => env('GOOGLE_TRANSLATE_KEY'),
    'google_timeout' => 20,
];
