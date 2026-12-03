<?php

declare(strict_types=1);

namespace DpEvents\Tests\Integration\Registration;

use DpEvents\Database\Schema;
use DpEvents\PostType\EventMeta;
use DpEvents\Registration\CapacityRepository;
use DpEvents\Registration\Registrar;
use DpEvents\Registration\RegistrationRepository;
use DpEvents\Registration\RegistrationResult;
use WP_UnitTestCase;

final class WaitlistOffTest extends WP_UnitTestCase
{
    public function set_up(): void
    {
        parent::set_up();
        Schema::install();
    }

    private function person(string $email): array
    {
        return ['first_name' => 'A', 'last_name' => 'B', 'email' => $email,
            'user_id' => 0, 'subscribe' => false, 'answers' => []];
    }

    public function test_full_with_waitlist_disabled_returns_full_and_inserts_nothing(): void
    {
        $eventId = self::factory()->post->create(['post_type' => 'dp_event']);
        update_post_meta($eventId, EventMeta::ALLOW_WAITLIST, '0');
        $cap = new CapacityRepository();
        $cap->setCapacity($eventId, 1);
        $regs = new RegistrationRepository();
        $registrar = new Registrar($cap, $regs);

        $first = $registrar->register($eventId, $this->person('one@example.com'));
        self::assertSame(RegistrationResult::OUTCOME_CONFIRMED, $first->outcome);

        $second = $registrar->register($eventId, $this->person('two@example.com'));
        self::assertSame(RegistrationResult::OUTCOME_FULL, $second->outcome);
        self::assertSame(0, $second->registrationId);
        self::assertNull($regs->findActiveByEmail($eventId, 'two@example.com'));
        self::assertSame(0, $cap->state($eventId)['waitlist_count']);
    }

    public function test_full_with_waitlist_enabled_still_waitlists(): void
    {
        $eventId = self::factory()->post->create(['post_type' => 'dp_event']);
        update_post_meta($eventId, EventMeta::ALLOW_WAITLIST, '1');
        $cap = new CapacityRepository();
        $cap->setCapacity($eventId, 1);
        $registrar = new Registrar($cap, new RegistrationRepository());
        $registrar->register($eventId, $this->person('one@example.com'));
        $second = $registrar->register($eventId, $this->person('two@example.com'));
        self::assertSame(RegistrationResult::OUTCOME_WAITLISTED, $second->outcome);
    }
}
