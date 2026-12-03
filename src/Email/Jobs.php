<?php

declare(strict_types=1);

namespace DpEvents\Email;

use DpEvents\PostType\SessionRepository;
use DpEvents\Registration\RegistrationRepository;
use DpEvents\Registration\Status;

defined('ABSPATH') || exit;

final class Jobs
{
    public const HOOK_SEND = 'dp_events_send_invite';
    public const HOOK_REMINDERS = 'dp_events_send_reminders';
    private const BATCH = 100;

    public static function invite(): InviteService
    {
        return new InviteService(new Mailer(), new SessionRepository());
    }

    /** Send a single invite of a given kind (async target). */
    public static function runSend(int $registrationId, string $kind): void
    {
        $repo = new RegistrationRepository();
        $registration = $repo->get($registrationId);
        if ($registration === null) {
            return;
        }
        $invite = self::invite();
        match ($kind) {
            'confirmation' => $invite->sendConfirmation($registration),
            'promotion' => $invite->sendPromotion($registration),
            'waitlist' => $invite->sendWaitlist($registration),
            default => null,
        };
    }

    /** Process a batch of reminders, self-rescheduling until done. */
    public static function runReminderBatch(int $eventId, int $offset): void
    {
        $repo = new RegistrationRepository();
        $confirmed = $repo->forEvent($eventId, [Status::Confirmed]);
        $slice = array_slice($confirmed, $offset, self::BATCH);
        if ($slice === []) {
            return;
        }
        $invite = self::invite();
        foreach ($slice as $registration) {
            // Test seam: allow integration test to observe without sending real mail.
            $captured = apply_filters('dp_events_test_capture_reminder', null, $registration);
            if ($captured === null) {
                $invite->sendReminder($registration);
            }
        }
        $next = $offset + self::BATCH;
        if (count($confirmed) > $next) {
            ReminderScheduler::enqueueBatch($eventId, $next);
        }
    }

}
