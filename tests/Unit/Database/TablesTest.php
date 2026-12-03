<?php

declare(strict_types=1);

namespace DpEvents\Tests\Unit\Database;

use DpEvents\Database\Tables;
use PHPUnit\Framework\TestCase;

final class TablesTest extends TestCase
{
    public function test_prefixes_all_table_names(): void
    {
        self::assertSame('wp_dp_event_sessions', Tables::sessions('wp_'));
        self::assertSame('wp_dp_event_registrations', Tables::registrations('wp_'));
        self::assertSame('wp_dp_event_registration_meta', Tables::registrationMeta('wp_'));
        self::assertSame('wp_dp_event_capacity', Tables::capacity('wp_'));
    }
}
