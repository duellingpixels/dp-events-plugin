<?php

declare(strict_types=1);

namespace DpEvents\Calendar;

use DateTimeImmutable;
use DateTimeZone;
use DpEvents\PostType\Session;

defined('ABSPATH') || exit;

final class Links
{
    public static function google(string $title, string $description, Session $session): string
    {
        $dates = self::compact($session->startsAtUtc) . '/' . self::compact($session->endsAtUtc);

        return 'https://calendar.google.com/calendar/render?' . http_build_query([
            'action' => 'TEMPLATE',
            'text' => $title,
            'details' => $description,
            'location' => $session->location,
            'dates' => $dates,
        ]);
    }

    public static function outlook(string $title, string $description, Session $session): string
    {
        return 'https://outlook.live.com/calendar/0/deeplink/compose?' . http_build_query([
            'path' => '/calendar/action/compose',
            'rru' => 'addevent',
            'subject' => $title,
            'body' => $description,
            'location' => $session->location,
            'startdt' => self::iso($session->startsAtUtc),
            'enddt' => self::iso($session->endsAtUtc),
        ]);
    }

    private static function compact(string $mysqlDatetime): string
    {
        return (new DateTimeImmutable($mysqlDatetime, new DateTimeZone('UTC')))->format('Ymd\THis\Z');
    }

    private static function iso(string $mysqlDatetime): string
    {
        return (new DateTimeImmutable($mysqlDatetime, new DateTimeZone('UTC')))->format('Y-m-d\TH:i:s\Z');
    }
}
