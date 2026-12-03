<?php

declare(strict_types=1);

namespace DpEvents\Registration;

use DpEvents\Database\Tables;
use wpdb;

defined('ABSPATH') || exit;

final class RegistrationRepository
{
    private wpdb $db;
    private string $table;
    private string $metaTable;

    public function __construct(?wpdb $db = null)
    {
        global $wpdb;
        $this->db = $db ?? $wpdb;
        $this->table = Tables::registrations($this->db->prefix);
        $this->metaTable = Tables::registrationMeta($this->db->prefix);
    }

    /**
     * Insert or reactivate a registration for (event_id, email).
     *
     * @param array{status:Status,first_name:string,last_name:string,email:string,user_id:int,subscribed_newsletter?:bool} $data
     */
    public function upsert(int $eventId, array $data): int
    {
        $now = current_time('mysql', true);
        $token = wp_generate_password(40, false, false) . bin2hex(random_bytes(12));

        $this->db->query(
            $this->db->prepare(
                "INSERT INTO {$this->table}
                    (event_id, status, first_name, last_name, email, user_id, token, subscribed_newsletter, created_at, cancelled_at)
                 VALUES (%d, %s, %s, %s, %s, %d, %s, %d, %s, NULL)
                 ON DUPLICATE KEY UPDATE
                    status = VALUES(status),
                    first_name = VALUES(first_name),
                    last_name = VALUES(last_name),
                    user_id = VALUES(user_id),
                    subscribed_newsletter = VALUES(subscribed_newsletter),
                    cancelled_at = NULL",
                $eventId,
                $data['status']->value,
                $data['first_name'],
                $data['last_name'],
                $data['email'],
                $data['user_id'],
                $token,
                (int) ($data['subscribed_newsletter'] ?? false),
                $now
            )
        );

        $id = (int) $this->db->get_var(
            $this->db->prepare(
                "SELECT id FROM {$this->table} WHERE event_id = %d AND email = %s",
                $eventId,
                $data['email']
            )
        );

        return $id;
    }

    public function findActiveByEmail(int $eventId, string $email): ?Registration
    {
        $row = $this->db->get_row(
            $this->db->prepare(
                "SELECT * FROM {$this->table}
                 WHERE event_id = %d AND email = %s AND status IN ('confirmed','waitlisted')",
                $eventId,
                $email
            ),
            ARRAY_A
        );

        return $row ? Registration::fromRow($row) : null;
    }

    public function findByToken(string $token): ?Registration
    {
        $row = $this->db->get_row(
            $this->db->prepare("SELECT * FROM {$this->table} WHERE token = %s", $token),
            ARRAY_A
        );

        return $row ? Registration::fromRow($row) : null;
    }

    public function get(int $id): ?Registration
    {
        $row = $this->db->get_row(
            $this->db->prepare("SELECT * FROM {$this->table} WHERE id = %d", $id),
            ARRAY_A
        );

        return $row ? Registration::fromRow($row) : null;
    }

    public function oldestWaitlisted(int $eventId): ?Registration
    {
        $row = $this->db->get_row(
            $this->db->prepare(
                "SELECT * FROM {$this->table}
                 WHERE event_id = %d AND status = 'waitlisted'
                 ORDER BY created_at ASC, id ASC LIMIT 1",
                $eventId
            ),
            ARRAY_A
        );

        return $row ? Registration::fromRow($row) : null;
    }

    public function setStatus(int $id, Status $status): void
    {
        $this->db->update($this->table, ['status' => $status->value], ['id' => $id]);
    }

    public function markCancelled(int $id): void
    {
        $this->db->update(
            $this->table,
            ['status' => Status::Cancelled->value, 'cancelled_at' => current_time('mysql', true)],
            ['id' => $id]
        );
    }

    /** @param array<string,string> $answers */
    public function saveAnswers(int $registrationId, array $answers): void
    {
        $this->db->delete($this->metaTable, ['registration_id' => $registrationId]);
        foreach ($answers as $key => $value) {
            $this->db->insert($this->metaTable, [
                'registration_id' => $registrationId,
                'meta_key' => $key,
                'meta_value' => $value,
            ]);
        }
    }

    /** @return array<string,string> */
    public function answers(int $registrationId): array
    {
        $rows = $this->db->get_results(
            $this->db->prepare(
                "SELECT meta_key, meta_value FROM {$this->metaTable} WHERE registration_id = %d",
                $registrationId
            ),
            ARRAY_A
        );
        $out = [];
        foreach ($rows ?: [] as $row) {
            $out[(string) $row['meta_key']] = (string) $row['meta_value'];
        }

        return $out;
    }

    /**
     * True if $email has a confirmed/waitlisted registration in any of $eventIds.
     * @param list<int> $eventIds
     */
    public function hasActiveByEmailInEvents(string $email, array $eventIds): bool
    {
        $eventIds = array_values(array_filter(array_map('intval', $eventIds)));
        if ($eventIds === []) {
            return false;
        }
        $placeholders = implode(',', array_fill(0, count($eventIds), '%d'));
        $sql = "SELECT 1 FROM {$this->table}
                WHERE email = %s AND status IN ('confirmed','waitlisted')
                AND event_id IN ($placeholders) LIMIT 1";
        $params = array_merge([$email], $eventIds);
        return (bool) $this->db->get_var($this->db->prepare($sql, ...$params));
    }

    /**
     * Registrations across a set of events, filtered by status, newest first.
     * @param list<int> $eventIds
     * @param list<Status> $statuses
     * @return list<Registration>
     */
    public function forEvents(array $eventIds, array $statuses): array
    {
        $eventIds = array_values(array_filter(array_map('intval', $eventIds)));
        if ($eventIds === [] || $statuses === []) {
            return [];
        }
        $eventPlaceholders = implode(',', array_fill(0, count($eventIds), '%d'));
        $statusValues = array_map(static fn (Status $s): string => $s->value, $statuses);
        $statusPlaceholders = implode(',', array_fill(0, count($statusValues), '%s'));
        $sql = "SELECT * FROM {$this->table}
                WHERE event_id IN ($eventPlaceholders) AND status IN ($statusPlaceholders)
                ORDER BY created_at DESC, id DESC";
        $params = array_merge($eventIds, $statusValues);
        $rows = $this->db->get_results($this->db->prepare($sql, ...$params), ARRAY_A) ?: [];

        return array_map([Registration::class, 'fromRow'], $rows);
    }

    /**
     * @param list<Status> $statuses
     * @return list<Registration>
     */
    public function forEvent(int $eventId, array $statuses): array
    {
        $placeholders = implode(',', array_fill(0, count($statuses), '%s'));
        $values = array_map(static fn (Status $s): string => $s->value, $statuses);
        $rows = $this->db->get_results(
            $this->db->prepare(
                "SELECT * FROM {$this->table}
                 WHERE event_id = %d AND status IN ({$placeholders})
                 ORDER BY created_at ASC, id ASC",
                $eventId,
                ...$values
            ),
            ARRAY_A
        );

        return array_map([Registration::class, 'fromRow'], $rows ?: []);
    }
}
