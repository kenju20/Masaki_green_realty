<?php

namespace Database\Seeders;

use App\Models\AgentProfile;
use App\Models\BlogPost;
use App\Models\ExchangeRate;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * TEST DATA ONLY, for the automated browser tests (B19, DEC-121). Run by scripts/e2e-prepare.sh
 * on a throw-away database after the normal seeders and the real-listings import. It makes test
 * accounts with a known password, so it refuses to run on the live site. It is never part of the
 * .sql files.
 */
class EndToEndSeeder extends Seeder
{
    public const PASSWORD = 'local-test-pass';

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('EndToEndSeeder makes test accounts and must never run on the live site.');
        }

        $make = function (string $email, string $name, string $role) {
            $u = User::firstOrNew(['email' => $email]);
            $u->name = $name;
            $u->forceFill(['role' => $role, 'status' => 'active', 'password' => Hash::make(self::PASSWORD), 'email_verified_at' => now()])->save();

            return $u;
        };
        $make('test-super@example.test', 'Test Super', 'super_admin');
        $make('test-admin@example.test', 'Test Admin', 'admin');
        $make('test-client@example.test', 'Test Client', 'client');
        $agent = $make('test-agent@example.test', 'Amina Juma', 'agent');
        if (! $agent->agentProfile) {
            $profile = new AgentProfile(['display_name' => 'Amina Juma', 'phone' => '+255 711 000 111', 'specialty' => 'Residential sales', 'areas' => 'Masaki, Oyster Bay']);
            $profile->slug = AgentProfile::uniqueSlug('Amina Juma');
            $agent->agentProfile()->save($profile);
        }

        ExchangeRate::updateOrCreate(['rate_date' => today()->toDateString(), 'source' => 'manual'],
            ['base' => 'USD', 'quote' => 'TZS', 'rate' => 2600, 'fetched_at' => now()]);

        // one published article, so the Insights pages have something to show
        if ($post = BlogPost::orderBy('id')->first()) {
            $post->status = 'published';
            $post->published_at = now()->subDay();
            $post->save();
        }
    }
}
