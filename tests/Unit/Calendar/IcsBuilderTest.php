<?php

declare(strict_types=1);

namespace DpEvents\Tests\Unit\Calendar;

use Brain\Monkey;
use Brain\Monkey\Functions;
use DpEvents\Calendar\IcsBuilder;
use DpEvents\PostType\Session;
use PHPUnit\Framework\TestCase;

final class IcsBuilderTest extends TestCase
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

    public function test_builds_one_vevent_per_session_in_utc(): void
    {
        $sessions = [
            new Session(1, 50, '2026-06-01 09:00:00', '2026-06-01 10:00:00', 'Room A', 0),
            new Session(2, 50, '2026-06-08 09:00:00', '2026-06-08 10:00:00', 'Room A', 1),
        ];
        $ics = (new IcsBuilder())->build(50, 'Welding 101', 'Learn welding', $sessions, 'reg-token-123');

        self::assertStringContainsString('BEGIN:VCALENDAR', $ics);
        self::assertSame(2, substr_count($ics, 'BEGIN:VEVENT'));
        self::assertStringContainsString('DTSTART:20260601T090000Z', $ics);
        self::assertStringContainsString('DTEND:20260601T100000Z', $ics);
        self::assertStringContainsString('SUMMARY:Welding 101', $ics);
        self::assertStringContainsString('LOCATION:Room A', $ics);
        self::assertStringContainsString('SEQUENCE:0', $ics);
        // Stable per-session UID derived from event + session ids:
        self::assertStringContainsString('UID:dp-event-50-session-1@example.com', $ics);
        self::assertStringContainsString('END:VCALENDAR', $ics);
    }

    public function test_escapes_special_characters(): void
    {
        $sessions = [new Session(3, 7, '2026-06-01 09:00:00', '2026-06-01 10:00:00', 'A, B; C', 0)];
        $ics = (new IcsBuilder())->build(7, 'Title, with; chars', 'Line1\nLine2', $sessions, 'tok');
        self::assertStringContainsString('LOCATION:A\, B\; C', $ics);
        self::assertStringContainsString('SUMMARY:Title\, with\; chars', $ics);
    }
}
