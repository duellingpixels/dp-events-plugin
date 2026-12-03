<?php

declare(strict_types=1);

namespace DpEvents\Admin;

use DpEvents\PostType\EventMeta;
use DpEvents\PostType\MultiVenueRepository;
use DpEvents\Registration\RegistrationRepository;
use DpEvents\Registration\Status;

defined('ABSPATH') || exit;

final class CsvExporter
{
    public function forEvent(int $eventId): string
    {
        $repo = new RegistrationRepository();

        if (EventMeta::isParent($eventId)) {
            $children = (new MultiVenueRepository())->allChildren($eventId);
            $childIds = array_map(static fn ($p) => (int) $p->ID, $children);
            $registrations = $repo->forEvents($childIds, [Status::Confirmed, Status::Waitlisted]);
            // Questions are set on each location, not on the parent: use every
            // location's question keys as columns (first seen first, no repeats).
            $questionKeys = [];
            foreach ($childIds as $childId) {
                foreach (EventMeta::questions($childId) as $question) {
                    if (!in_array($question['key'], $questionKeys, true)) {
                        $questionKeys[] = $question['key'];
                    }
                }
            }
            $header = array_merge(['location', 'first_name', 'last_name', 'email', 'status', 'newsletter'], $questionKeys);
            $handle = fopen('php://temp', 'r+');
            fputcsv($handle, self::safeRow($header));
            foreach ($registrations as $registration) {
                $answers = $repo->answers($registration->id);
                $row = [
                    get_the_title($registration->eventId),
                    $registration->firstName,
                    $registration->lastName,
                    $registration->email,
                    $registration->status->value,
                    $registration->subscribedNewsletter ? 'yes' : 'no',
                ];
                foreach ($questionKeys as $key) {
                    $row[] = $answers[$key] ?? '';
                }
                fputcsv($handle, self::safeRow($row));
            }
        } else {
            $registrations = $repo->forEvent($eventId, [Status::Confirmed, Status::Waitlisted]);
            $questionKeys = array_map(static fn (array $q): string => $q['key'], EventMeta::questions($eventId));
            $header = array_merge(['first_name', 'last_name', 'email', 'status', 'newsletter'], $questionKeys);
            $handle = fopen('php://temp', 'r+');
            fputcsv($handle, self::safeRow($header));
            foreach ($registrations as $registration) {
                $answers = $repo->answers($registration->id);
                $row = [
                    $registration->firstName,
                    $registration->lastName,
                    $registration->email,
                    $registration->status->value,
                    $registration->subscribedNewsletter ? 'yes' : 'no',
                ];
                foreach ($questionKeys as $key) {
                    $row[] = $answers[$key] ?? '';
                }
                fputcsv($handle, self::safeRow($row));
            }
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * Stop spreadsheet programs treating a cell as a formula: any cell that
     * starts with =, +, -, @, tab or carriage return gets a leading single quote.
     *
     * @param array<int,mixed> $row
     * @return list<string>
     */
    private static function safeRow(array $row): array
    {
        return array_values(array_map(static function ($cell): string {
            $cell = (string) $cell;
            if ($cell !== '' && in_array($cell[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'" . $cell;
            }

            return $cell;
        }, $row));
    }

    public function stream(int $eventId): void
    {
        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="event-' . $eventId . '-registrations.csv"');
        echo $this->forEvent($eventId); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- CSV stream
        exit;
    }
}
