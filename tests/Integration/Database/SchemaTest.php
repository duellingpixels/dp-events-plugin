<?php

declare(strict_types=1);

namespace DpEvents\Tests\Integration\Database;

use DpEvents\Database\Schema;
use DpEvents\Database\Tables;
use WP_UnitTestCase;

final class SchemaTest extends WP_UnitTestCase
{
    public function test_creates_all_tables(): void
    {
        global $wpdb;
        Schema::install();

        foreach (
            [
                Tables::sessions($wpdb->prefix),
                Tables::registrations($wpdb->prefix),
                Tables::registrationMeta($wpdb->prefix),
                Tables::capacity($wpdb->prefix),
            ] as $table
        ) {
            $found = $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table));
            self::assertSame($table, $found, "Missing table {$table}");
        }
    }

    public function test_schema_is_idempotent(): void
    {
        Schema::install();
        $secondRun = Schema::install(); // returns dbDelta's change list
        self::assertSame([], $secondRun, 'Second dbDelta run must report zero changes');
    }
}
