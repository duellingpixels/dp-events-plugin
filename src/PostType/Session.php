<?php

declare(strict_types=1);

namespace DpEvents\PostType;

defined('ABSPATH') || exit;

final class Session
{
    public function __construct(
        public readonly int $id,
        public readonly int $eventId,
        public readonly string $startsAtUtc, // 'Y-m-d H:i:s'
        public readonly string $endsAtUtc,
        public readonly string $location,
        public readonly int $sortOrder,
    ) {
    }

    /** @param array<string,mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['event_id'],
            (string) $row['starts_at'],
            (string) $row['ends_at'],
            (string) $row['location'],
            (int) $row['sort_order'],
        );
    }
}
