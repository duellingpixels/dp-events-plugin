<?php

declare(strict_types=1);

namespace DpEvents\PostType;

use DpEvents\Database\Tables;
use wpdb;

defined('ABSPATH') || exit;

final class SessionRepository
{
    private wpdb $db;
    private string $table;

    public function __construct(?wpdb $db = null)
    {
        global $wpdb;
        $this->db = $db ?? $wpdb;
        $this->table = Tables::sessions($this->db->prefix);
    }

    /**
     * Replace all sessions for an event (used on event save).
     *
     * @param list<array{starts_at:string,ends_at:string,location:string}> $sessions
     */
    public function replaceForEvent(int $eventId, array $sessions): void
    {
        $this->db->delete($this->table, ['event_id' => $eventId]);
        $order = 0;
        foreach ($sessions as $session) {
            $this->db->insert($this->table, [
                'event_id' => $eventId,
                'starts_at' => $session['starts_at'],
                'ends_at' => $session['ends_at'],
                'location' => $session['location'],
                'sort_order' => $order++,
            ]);
        }
    }

    /** @return list<Session> */
    public function forEvent(int $eventId): array
    {
        $rows = $this->db->get_results(
            $this->db->prepare(
                "SELECT * FROM {$this->table} WHERE event_id = %d ORDER BY starts_at ASC, id ASC",
                $eventId
            ),
            ARRAY_A
        );

        return array_map([Session::class, 'fromRow'], $rows ?: []);
    }

    /**
     * The event's own sessions, or — if it has none and is a multi-venue child —
     * its parent's sessions. Empty if neither has any.
     * @return list<Session>
     */
    public function effectiveForEvent(int $eventId): array
    {
        $own = $this->forEvent($eventId);
        if ($own !== []) {
            return $own;
        }
        $parentId = EventMeta::parentEvent($eventId);
        return $parentId > 0 ? $this->forEvent($parentId) : [];
    }

    public function firstStartUtc(int $eventId): ?string
    {
        $value = $this->db->get_var(
            $this->db->prepare(
                "SELECT starts_at FROM {$this->table} WHERE event_id = %d ORDER BY starts_at ASC LIMIT 1",
                $eventId
            )
        );

        return $value !== null ? (string) $value : null;
    }
}
