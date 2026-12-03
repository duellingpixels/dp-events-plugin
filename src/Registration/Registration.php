<?php

declare(strict_types=1);

namespace DpEvents\Registration;

defined('ABSPATH') || exit;

final class Registration
{
    public function __construct(
        public readonly int $id,
        public readonly int $eventId,
        public readonly Status $status,
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $email,
        public readonly int $userId,
        public readonly string $token,
        public readonly bool $subscribedNewsletter,
    ) {
    }

    /** @param array<string,mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['event_id'],
            Status::from((string) $row['status']),
            (string) $row['first_name'],
            (string) $row['last_name'],
            (string) $row['email'],
            (int) $row['user_id'],
            (string) $row['token'],
            (bool) $row['subscribed_newsletter'],
        );
    }
}
