<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use Tests\Feature\DatabaseTest;

/** The phpMyAdmin files in database/sql/ (B2, DEC-022). */
class SqlFilesTest extends TestCase
{
    private function sql(string $file): string
    {
        return file_get_contents(dirname(__DIR__, 2).'/database/sql/'.$file);
    }

    public function test_schema_sql_creates_every_table_and_never_drops_any(): void
    {
        $schema = $this->sql('schema.sql');
        preg_match_all('/^CREATE TABLE `([a-z_]+)`/m', $schema, $m);

        $expected = [...DatabaseTest::TABLES, 'migrations'];
        sort($expected);
        $found = $m[1];
        sort($found);
        $this->assertSame($expected, $found, 'schema.sql is out of date: run database/sql/build-sql.sh');
        $this->assertStringNotContainsStringIgnoringCase('DROP TABLE', $schema);
        $this->assertStringNotContainsString('sandbox mode', $schema);
    }

    public function test_seed_sql_has_the_starting_data_and_no_secrets(): void
    {
        $seed = $this->sql('seed.sql');

        $this->assertStringContainsString("'admin@masakigreenrealty.co.tz'", $seed);
        $this->assertDoesNotMatchRegularExpression('/\$2[aby]\$\d{2}\$/', $seed, 'No password hashes in seed.sql');
        $this->assertSame(9, preg_match_all('/^INSERT INTO `categories`/m', $seed));
        $this->assertStringNotContainsString('sandbox mode', $seed);
    }
}
