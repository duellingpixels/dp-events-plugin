<?php

declare(strict_types=1);

namespace DpEvents\Calendar;

use DateTimeImmutable;
use DateTimeZone;
use DpEvents\PostType\Session;

defined('ABSPATH') || exit;

final class IcsBuilder
{
    /**
     * @param list<Session> $sessions
     */
    public function build(
        int $eventId,
        string $title,
        string $description,
        array $sessions,
        string $token,
        string $defaultLocation = '',
        string $joinUrl = ''
    ): string {
        $host = (string) parse_url(home_url(), PHP_URL_HOST) ?: 'localhost';
        $stamp = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Ymd\THis\Z');

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Duelling Pixels//DP Events//EN',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
        ];

        foreach ($sessions as $session) {
            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:dp-event-' . $eventId . '-session-' . $session->id . '@' . $host;
            $lines[] = 'SEQUENCE:' . $session->sortOrder;
            $lines[] = 'DTSTAMP:' . $stamp;
            $lines[] = 'DTSTART:' . $this->utc($session->startsAtUtc);
            $lines[] = 'DTEND:' . $this->utc($session->endsAtUtc);
            $lines[] = 'SUMMARY:' . $this->escape($title);
            $lines[] = 'DESCRIPTION:' . $this->escape($description);
            $loc = $session->location !== '' ? $session->location : $defaultLocation;
            if ($loc !== '') {
                $lines[] = 'LOCATION:' . $this->escape($loc);
            }
            if ($joinUrl !== '') {
                $lines[] = 'URL:' . $this->escape($joinUrl);
            }
            $lines[] = 'END:VEVENT';
        }

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", $lines) . "\r\n";
    }

    private function utc(string $mysqlDatetime): string
    {
        $dt = new DateTimeImmutable($mysqlDatetime, new DateTimeZone('UTC'));

        return $dt->format('Ymd\THis\Z');
    }

    private function escape(string $value): string
    {
        $value = str_replace('\\', '\\\\', $value);
        $value = str_replace([',', ';'], ['\\,', '\\;'], $value);

        return str_replace(["\r\n", "\n"], '\\n', $value);
    }
}
