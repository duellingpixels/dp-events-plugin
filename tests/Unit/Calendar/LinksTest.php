<?php

declare(strict_types=1);

namespace DpEvents\Tests\Unit\Calendar;

use DpEvents\Calendar\Links;
use DpEvents\PostType\Session;
use PHPUnit\Framework\TestCase;

final class LinksTest extends TestCase
{
    public function test_google_link_uses_utc_dates_and_title(): void
    {
        $session = new Session(1, 5, '2026-06-01 09:00:00', '2026-06-01 10:00:00', 'Room A', 0);
        $url = Links::google('Welding 101', 'Learn welding', $session);

        self::assertStringContainsString('https://calendar.google.com/calendar/render?action=TEMPLATE', $url);
        self::assertStringContainsString('dates=20260601T090000Z%2F20260601T100000Z', $url);
        self::assertStringContainsString('text=Welding+101', $url);
        self::assertStringContainsString('location=Room+A', $url);
    }

    public function test_outlook_link_contains_iso_times(): void
    {
        $session = new Session(1, 5, '2026-06-01 09:00:00', '2026-06-01 10:00:00', 'Room A', 0);
        $url = Links::outlook('Welding 101', 'desc', $session);
        self::assertStringContainsString('outlook.live.com/calendar/0/deeplink/compose', $url);
        self::assertStringContainsString('startdt=2026-06-01T09%3A00%3A00Z', $url);
        self::assertStringContainsString('enddt=2026-06-01T10%3A00%3A00Z', $url);
    }
}
