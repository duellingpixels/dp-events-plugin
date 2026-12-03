<?php

declare(strict_types=1);

namespace DpEvents\Registration;

use DpEvents\PostType\EventMeta;

defined('ABSPATH') || exit;

final class Registrar
{
    public function __construct(
        private readonly CapacityRepository $capacity,
        private readonly RegistrationRepository $registrations,
    ) {
    }

    /**
     * @param array{first_name:string,last_name:string,email:string,user_id:int,subscribe:bool,answers:array<string,string>} $person
     */
    public function register(int $eventId, array $person): RegistrationResult
    {
        // 1. Short-circuit if already actively registered (no counter change).
        $existing = $this->registrations->findActiveByEmail($eventId, $person['email']);
        if ($existing !== null) {
            return new RegistrationResult(RegistrationResult::OUTCOME_ALREADY, $existing->id);
        }

        // 2. Ensure a capacity row exists (default unlimited) so the atomic gate always has a row to UPDATE.
        $this->capacity->ensureRow($eventId);

        // Atomic capacity gate decides confirmed vs waitlisted/full.
        if ($this->capacity->claimConfirmedSpot($eventId)) {
            $status = Status::Confirmed;
        } elseif (EventMeta::allowWaitlist($eventId)) {
            $this->capacity->incrementWaitlist($eventId);
            $status = Status::Waitlisted;
        } else {
            // Full and waitlist disabled: reject without persisting.
            return new RegistrationResult(RegistrationResult::OUTCOME_FULL, 0);
        }

        // 3. Persist (insert or reactivate cancelled row).
        $id = $this->registrations->upsert($eventId, [
            'status' => $status,
            'first_name' => $person['first_name'],
            'last_name' => $person['last_name'],
            'email' => $person['email'],
            'user_id' => $person['user_id'],
            'subscribed_newsletter' => $person['subscribe'],
        ]);
        $this->registrations->saveAnswers($id, $person['answers']);

        $position = $status === Status::Waitlisted ? $this->waitlistPosition($eventId, $id) : null;

        do_action('dp_events_registered', $id, $eventId, $status->value);

        return new RegistrationResult($status->value, $id, $position);
    }

    /** Cancel a registration; auto-promote the oldest waitlister. Returns promoted id or null. */
    public function cancelById(int $registrationId): ?int
    {
        $registration = $this->registrations->get($registrationId);
        if ($registration === null || !$registration->status->isActive()) {
            return null;
        }

        $eventId = $registration->eventId;
        $wasConfirmed = $registration->status === Status::Confirmed;

        $this->registrations->markCancelled($registrationId);
        if ($wasConfirmed) {
            $this->capacity->releaseConfirmedSpot($eventId);
        } else {
            $this->capacity->decrementWaitlist($eventId);
        }

        do_action('dp_events_cancelled', $registrationId, $eventId);

        if (!$wasConfirmed) {
            return null; // a freed waitlist seat does not promote anyone
        }

        return $this->promoteNext($eventId);
    }

    private function promoteNext(int $eventId): ?int
    {
        $next = $this->registrations->oldestWaitlisted($eventId);
        if ($next === null) {
            return null;
        }
        if (!$this->capacity->claimConfirmedSpot($eventId)) {
            return null; // still full (capacity lowered etc.)
        }
        $this->capacity->decrementWaitlist($eventId);
        $this->registrations->setStatus($next->id, Status::Confirmed);

        do_action('dp_events_promoted', $next->id, $eventId);

        return $next->id;
    }

    private function waitlistPosition(int $eventId, int $registrationId): int
    {
        $waitlisted = $this->registrations->forEvent($eventId, [Status::Waitlisted]);
        foreach ($waitlisted as $index => $registration) {
            if ($registration->id === $registrationId) {
                return $index + 1;
            }
        }

        return count($waitlisted);
    }
}
