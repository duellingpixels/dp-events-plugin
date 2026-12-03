<?php

declare(strict_types=1);

namespace DpEvents\Email;

use DpEvents\PostType\EventMeta;
use DpEvents\PostType\SessionRepository;

defined('ABSPATH') || exit;

final class ReminderScheduler
{
    public static function boot(): void
    {
        add_action(Jobs::HOOK_REMINDERS, [Jobs::class, 'runReminderBatch'], 10, 2);
        // Reschedule when an event (and thus its sessions/offset) is saved.
        add_action('dp_events_event_saved', [self::class, 'reschedule'], 10, 1);
    }

    public static function reschedule(int $eventId): void
    {
        self::clear($eventId);

        $offsetHours = EventMeta::reminderOffsetHours($eventId);
        if ($offsetHours <= 0) {
            return;
        }
        $effectiveSessions = (new SessionRepository())->effectiveForEvent($eventId);
        if ($effectiveSessions === []) {
            return;
        }
        $firstStart = $effectiveSessions[0]->startsAtUtc;
        $timestamp = strtotime($firstStart . ' UTC') - ($offsetHours * HOUR_IN_SECONDS);
        if ($timestamp <= time()) {
            return; // too late to remind
        }
        self::enqueueAt($timestamp, $eventId, 0);
    }

    public static function enqueueBatch(int $eventId, int $offset): void
    {
        // Continuation batch runs ASAP.
        self::enqueueAt(time() + 1, $eventId, $offset);
    }

    private static function enqueueAt(int $timestamp, int $eventId, int $offset): void
    {
        if (function_exists('as_schedule_single_action')) {
            as_schedule_single_action($timestamp, Jobs::HOOK_REMINDERS, [$eventId, $offset], 'dp-events');

            return;
        }
        wp_schedule_single_event($timestamp, Jobs::HOOK_REMINDERS, [$eventId, $offset]);
    }

    private static function clear(int $eventId): void
    {
        if (function_exists('as_unschedule_all_actions')) {
            as_unschedule_all_actions(Jobs::HOOK_REMINDERS, [$eventId, 0], 'dp-events');

            return;
        }
        $next = wp_next_scheduled(Jobs::HOOK_REMINDERS, [$eventId, 0]);
        if ($next) {
            wp_unschedule_event($next, Jobs::HOOK_REMINDERS, [$eventId, 0]);
        }
    }
}
