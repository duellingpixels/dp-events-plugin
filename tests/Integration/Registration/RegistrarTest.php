<?php

declare(strict_types=1);

namespace DpEvents\Tests\Integration\Registration;

use DpEvents\Database\Schema;
use DpEvents\Registration\CapacityRepository;
use DpEvents\Registration\Registrar;
use DpEvents\Registration\RegistrationRepository;
use DpEvents\Registration\RegistrationResult;
use DpEvents\Registration\Status;
use WP_UnitTestCase;

final class RegistrarTest extends WP_UnitTestCase
{
    private Registrar $registrar;
    private CapacityRepository $capacity;
    private RegistrationRepository $registrations;
    private int $eventId = 0;

    public function set_up(): void
    {
        parent::set_up();
        Schema::install();
        $this->capacity = new CapacityRepository();
        $this->registrations = new RegistrationRepository();
        $this->registrar = new Registrar($this->capacity, $this->registrations);
        $this->eventId = self::factory()->post->create(['post_type' => 'dp_event']);
        $this->capacity->setCapacity($this->eventId, 1);
    }

    /** @return array{first_name:string,last_name:string,email:string,user_id:int,subscribe:bool,answers:array<string,string>} */
    private function person(string $email): array
    {
        return ['first_name' => 'X', 'last_name' => 'Y', 'email' => $email, 'user_id' => 0, 'subscribe' => false, 'answers' => []];
    }

    public function test_first_registrant_is_confirmed(): void
    {
        $result = $this->registrar->register($this->eventId, $this->person('a@example.com'));
        self::assertSame(RegistrationResult::OUTCOME_CONFIRMED, $result->outcome);
    }

    public function test_second_registrant_is_waitlisted_with_position(): void
    {
        $this->registrar->register($this->eventId, $this->person('a@example.com'));
        $result = $this->registrar->register($this->eventId, $this->person('b@example.com'));
        self::assertSame(RegistrationResult::OUTCOME_WAITLISTED, $result->outcome);
        self::assertSame(1, $result->waitlistPosition);
    }

    public function test_duplicate_active_registration_is_idempotent_and_touches_no_counter(): void
    {
        $this->registrar->register($this->eventId, $this->person('a@example.com'));
        $result = $this->registrar->register($this->eventId, $this->person('a@example.com'));
        self::assertSame(RegistrationResult::OUTCOME_ALREADY, $result->outcome);
        self::assertSame(1, $this->capacity->state($this->eventId)['confirmed_count']);
    }

    public function test_cancel_promotes_oldest_waitlister(): void
    {
        $first = $this->registrar->register($this->eventId, $this->person('a@example.com'));
        $this->registrar->register($this->eventId, $this->person('b@example.com')); // waitlisted
        $this->registrar->register($this->eventId, $this->person('c@example.com')); // waitlisted

        $promotedId = $this->registrar->cancelById($first->registrationId);

        self::assertNotNull($promotedId);
        $promoted = $this->registrations->get($promotedId);
        self::assertSame(Status::Confirmed, $promoted->status);
        self::assertSame('b@example.com', $promoted->email); // oldest waitlister
        $state = $this->capacity->state($this->eventId);
        self::assertSame(1, $state['confirmed_count']);
        self::assertSame(1, $state['waitlist_count']);
    }

    public function test_registration_to_event_without_capacity_row_is_confirmed(): void
    {
        $freshEvent = self::factory()->post->create(['post_type' => 'dp_event']);
        // Note: setCapacity is never called for $freshEvent.
        $result = $this->registrar->register($freshEvent, $this->person('z@example.com'));
        self::assertSame(RegistrationResult::OUTCOME_CONFIRMED, $result->outcome);
        self::assertSame(1, $this->capacity->state($freshEvent)['confirmed_count']);
    }
}
