<?php

declare(strict_types=1);

namespace DpEvents\Email;

use DpEvents\Registration\Status;

defined('ABSPATH') || exit;

final class AsyncDispatcher
{
    public static function boot(): void
    {
        add_action(Jobs::HOOK_SEND, [Jobs::class, 'runSend'], 10, 2);

        add_action('dp_events_registered', [self::class, 'onRegistered'], 10, 3);
        add_action('dp_events_promoted', [self::class, 'onPromoted'], 10, 2);
    }

    public static function onRegistered(int $registrationId, int $eventId, string $status): void
    {
        $kind = $status === Status::Confirmed->value ? 'confirmation' : 'waitlist';
        self::sendNow($registrationId, $kind);
    }

    public static function onPromoted(int $registrationId, int $eventId): void
    {
        self::sendNow($registrationId, 'promotion');
    }

    /**
     * Send a single transactional email inline. These are time-sensitive, one-off messages,
     * so we send synchronously rather than via Action Scheduler (whose queue depends on
     * WP-Cron running). A mail failure must never break the registration request.
     */
    private static function sendNow(int $registrationId, string $kind): void
    {
        try {
            Jobs::runSend($registrationId, $kind);
        } catch (\Throwable $e) {
            error_log('[dp-events] transactional email failed (' . $kind . ' #' . $registrationId . '): ' . $e->getMessage());
        }
    }
}
