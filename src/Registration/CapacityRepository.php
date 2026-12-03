<?php

declare(strict_types=1);

namespace DpEvents\Registration;

use DpEvents\Database\Tables;
use wpdb;

defined('ABSPATH') || exit;

final class CapacityRepository
{
    private wpdb $db;
    private string $capacityTable;
    private string $registrationsTable;

    public function __construct(?wpdb $db = null)
    {
        global $wpdb;
        $this->db = $db ?? $wpdb;
        $this->capacityTable = Tables::capacity($this->db->prefix);
        $this->registrationsTable = Tables::registrations($this->db->prefix);
    }

    public function setCapacity(int $eventId, int $capacity): void
    {
        $now = current_time('mysql', true);
        // Upsert: keep existing counts, only update capacity.
        $this->db->query(
            $this->db->prepare(
                "INSERT INTO {$this->capacityTable} (event_id, capacity, confirmed_count, waitlist_count, updated_at)
                 VALUES (%d, %d, 0, 0, %s)
                 ON DUPLICATE KEY UPDATE capacity = VALUES(capacity), updated_at = VALUES(updated_at)",
                $eventId,
                max(0, $capacity),
                $now
            )
        );
    }

    /** Ensure a capacity row exists for the event (default unlimited), without touching an existing one. */
    public function ensureRow(int $eventId): void
    {
        $this->db->query(
            $this->db->prepare(
                "INSERT INTO {$this->capacityTable} (event_id, capacity, confirmed_count, waitlist_count, updated_at)
                 VALUES (%d, 0, 0, 0, %s)
                 ON DUPLICATE KEY UPDATE event_id = event_id",
                $eventId,
                current_time('mysql', true)
            )
        );
    }

    /** Atomically claim a confirmed seat. Returns true if a seat was secured. */
    public function claimConfirmedSpot(int $eventId): bool
    {
        // $wpdb->query() returns affected (changed) rows. Incrementing confirmed_count
        // by 1 always changes the row, so affected === 1 exactly when the WHERE matched
        // (i.e. a seat was available). The WHERE itself excludes the at-capacity case,
        // so this is correct regardless of MySQL's CLIENT_FOUND_ROWS mode.
        $affected = $this->db->query(
            $this->db->prepare(
                "UPDATE {$this->capacityTable}
                 SET confirmed_count = confirmed_count + 1, updated_at = %s
                 WHERE event_id = %d AND (capacity = 0 OR confirmed_count < capacity)",
                current_time('mysql', true),
                $eventId
            )
        );

        return $affected === 1;
    }

    public function releaseConfirmedSpot(int $eventId): void
    {
        $this->db->query(
            $this->db->prepare(
                "UPDATE {$this->capacityTable}
                 SET confirmed_count = GREATEST(confirmed_count - 1, 0), updated_at = %s
                 WHERE event_id = %d",
                current_time('mysql', true),
                $eventId
            )
        );
    }

    public function incrementWaitlist(int $eventId): void
    {
        $this->db->query(
            $this->db->prepare(
                "UPDATE {$this->capacityTable}
                 SET waitlist_count = waitlist_count + 1, updated_at = %s
                 WHERE event_id = %d",
                current_time('mysql', true),
                $eventId
            )
        );
    }

    public function decrementWaitlist(int $eventId): void
    {
        $this->db->query(
            $this->db->prepare(
                "UPDATE {$this->capacityTable}
                 SET waitlist_count = GREATEST(waitlist_count - 1, 0), updated_at = %s
                 WHERE event_id = %d",
                current_time('mysql', true),
                $eventId
            )
        );
    }

    /**
     * Live capacity state. For unlimited events (capacity 0), `spots_left` is
     * PHP_INT_MAX as an "effectively infinite" sentinel so numeric comparisons
     * (e.g. spots_left > 0) behave correctly; the REST layer maps it to null for JSON.
     *
     * Note: if no capacity row exists yet for the event, this returns all-zero
     * counts with capacity 0 (i.e. treated as unlimited). Registration code is
     * responsible for ensuring a capacity row exists before claiming seats.
     *
     * @return array{capacity:int,confirmed_count:int,waitlist_count:int,spots_left:int}
     */
    public function state(int $eventId): array
    {
        $row = $this->db->get_row(
            $this->db->prepare(
                "SELECT capacity, confirmed_count, waitlist_count FROM {$this->capacityTable} WHERE event_id = %d",
                $eventId
            ),
            ARRAY_A
        );

        $capacity = (int) ($row['capacity'] ?? 0);
        $confirmed = (int) ($row['confirmed_count'] ?? 0);
        $waitlist = (int) ($row['waitlist_count'] ?? 0);
        $spotsLeft = $capacity === 0 ? PHP_INT_MAX : max(0, $capacity - $confirmed);

        return [
            'capacity' => $capacity,
            'confirmed_count' => $confirmed,
            'waitlist_count' => $waitlist,
            'spots_left' => $spotsLeft,
        ];
    }

    public function isFull(int $eventId): bool
    {
        $state = $this->state($eventId);

        return $state['capacity'] > 0 && $state['confirmed_count'] >= $state['capacity'];
    }

    /** Repair counters from the registrations table (drift recovery). */
    public function recount(int $eventId): void
    {
        $confirmed = (int) $this->db->get_var(
            $this->db->prepare(
                "SELECT COUNT(*) FROM {$this->registrationsTable} WHERE event_id = %d AND status = 'confirmed'",
                $eventId
            )
        );
        $waitlisted = (int) $this->db->get_var(
            $this->db->prepare(
                "SELECT COUNT(*) FROM {$this->registrationsTable} WHERE event_id = %d AND status = 'waitlisted'",
                $eventId
            )
        );
        $this->db->query(
            $this->db->prepare(
                "UPDATE {$this->capacityTable}
                 SET confirmed_count = %d, waitlist_count = %d, updated_at = %s
                 WHERE event_id = %d",
                $confirmed,
                $waitlisted,
                current_time('mysql', true),
                $eventId
            )
        );
    }
}
