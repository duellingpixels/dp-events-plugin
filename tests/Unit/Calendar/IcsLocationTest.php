<?php

declare(strict_types=1);

namespace DpEvents\Tests\Unit\Calendar;

use Brain\Monkey;
use Brain\Monkey\Functions;
use DpEvents\Calendar\IcsBuilder;
use DpEvents\PostType\Session;
use PHPUnit\Framework\TestCase;

final class IcsLocationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\when('home_url')->justReturn('https://example.com');
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_child_address_is_default_location_session_overrides(): void
    {
        $sessions = [
            new Session(1, 9, '2026-09-01 09:00:00', '2026-09-01 10:00:00', '', 0),
            new Session(2, 9, '2026-09-02 09:00:00', '2026-09-02 10:00:00', 'Room B', 1),
        ];
        $ics = (new IcsBuilder())->build(9, 'Summit', 'Body', $sessions, 'tok',
            'Default Venue Address', 'https://join.example/x');

        self::assertStringContainsString('LOCATION:Default Venue Address', $ics);
        self::assertStringContainsString('LOCATION:Room B', $ics);
        self::assertStringContainsString('URL:https://join.example/x', $ics);
    }
}
