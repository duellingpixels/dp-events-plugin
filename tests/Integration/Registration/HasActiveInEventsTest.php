<?php
declare(strict_types=1);
namespace DpEvents\Tests\Integration\Registration;

use DpEvents\Database\Schema;
use DpEvents\Registration\RegistrationRepository;
use DpEvents\Registration\Status;
use WP_UnitTestCase;

final class HasActiveInEventsTest extends WP_UnitTestCase
{
    public function set_up(): void
    {
        parent::set_up();
        Schema::install();
    }

    public function test_detects_other_active_registration_for_email(): void
    {
        $repo = new RegistrationRepository();
        $repo->upsert(101, ['status' => Status::Confirmed, 'first_name' => 'A', 'last_name' => 'B',
            'email' => 'x@example.com', 'user_id' => 0, 'subscribed_newsletter' => false]);
        $repo->upsert(102, ['status' => Status::Waitlisted, 'first_name' => 'A', 'last_name' => 'B',
            'email' => 'x@example.com', 'user_id' => 0, 'subscribed_newsletter' => false]);

        self::assertTrue($repo->hasActiveByEmailInEvents('x@example.com', [102, 103]));
        self::assertFalse($repo->hasActiveByEmailInEvents('x@example.com', [103, 104]));
        self::assertFalse($repo->hasActiveByEmailInEvents('x@example.com', []));
    }
}
