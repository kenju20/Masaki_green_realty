<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// Site settings (Super admin only, DEC-028). Values from plan/docs/BRAND_AND_CONTACTS.md.
// No passwords or keys here: those live only in .env on the server.
class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $rows = [
            ['site_name', 'Masaki Green Realty', 'string'],
            ['legal_name', 'Masaki Green Realty Limited', 'string'],          // DEC-076
            ['tagline', 'Buy. Sell. Invest.', 'string'],
            ['phone', '+255 657 633 698', 'string'],
            ['whatsapp_number', '255657633698', 'string'],                    // DEC-038
            ['public_email', 'info@masakigreenrealty.co.tz', 'string'],       // DEC-049
            ['legal_email', 'legal@masakigreenrealty.co.tz', 'string'],       // DEC-077
            ['address', '190 Kimweri Road, Masaki, Dar es Salaam, Tanzania', 'string'],
            ['default_locale', 'en', 'string'],                               // DEC-063
            ['enabled_locales', '["en"]', 'json'],                            // DEC-040
            ['social_links', '{"facebook":null,"instagram":null,"x":null,"linkedin":null}', 'json'], // DEC-057: no links yet
        ];
        foreach ($rows as [$key, $value, $type]) {
            DB::table('settings')->updateOrInsert(['key' => $key], [
                'value' => $value, 'type' => $type, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }
}
