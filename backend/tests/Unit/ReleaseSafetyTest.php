<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/** Guards for the manual cPanel release (plan/docs/DEPLOYMENT.md). */
class ReleaseSafetyTest extends TestCase
{
    private function envExample(): array
    {
        $values = [];
        foreach (file(dirname(__DIR__, 2).'/.env.example', FILE_IGNORE_NEW_LINES) as $line) {
            if (preg_match('/^([A-Z0-9_]+)=(.*)$/', $line, $m)) {
                $values[$m[1]] = trim($m[2], '"');
            }
        }

        return $values;
    }

    public function test_env_example_has_production_defaults_and_no_secrets(): void
    {
        $env = $this->envExample();

        $this->assertSame('production', $env['APP_ENV']);
        $this->assertSame('false', $env['APP_DEBUG']);
        foreach (['APP_KEY', 'DB_PASSWORD', 'MAIL_PASSWORD', 'DB_USERNAME', 'DB_DATABASE'] as $key) {
            $this->assertSame('', $env[$key], "$key must be empty in .env.example");
        }
    }

    public function test_index_php_makes_its_own_folder_the_public_folder(): void
    {
        $index = file_get_contents(dirname(__DIR__, 2).'/public/index.php');

        $this->assertStringContainsString('$app->usePublicPath(__DIR__);', $index);
    }
}
