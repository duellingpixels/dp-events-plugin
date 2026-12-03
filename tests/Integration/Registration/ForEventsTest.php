<?php
declare(strict_types=1);
namespace DpEvents\Tests\Integration\Registration;

use DpEvents\Registration\RegistrationRepository;
use DpEvents\Registration\Status;
use WP_UnitTestCase;

final class ForEventsTest extends WP_UnitTestCase
{
    public function test_aggregates_registrations_across_events_with_status_filter(): void
    {
        $repo = new RegistrationRepository();
        $repo->upsert(201, ['status' => Status::Confirmed, 'first_name' => 'A', 'last_name' => 'B', 'email' => 'a@example.net', 'user_id' => 0, 'subscribed_newsletter' => false]);
        $repo->upsert(202, ['status' => Status::Waitlisted, 'first_name' => 'C', 'last_name' => 'D', 'email' => 'c@example.net', 'user_id' => 0, 'subscribed_newsletter' => false]);
        $repo->upsert(203, ['status' => Status::Confirmed, 'first_name' => 'E', 'last_name' => 'F', 'email' => 'e@example.net', 'user_id' => 0, 'subscribed_newsletter' => false]);

        $all = $repo->forEvents([201, 202], [Status::Confirmed, Status::Waitlisted, Status::Cancelled]);
        self::assertCount(2, $all);
        $byEmail = [];
        foreach ($all as $r) { $byEmail[$r->email] = $r->eventId; }
        self::assertSame(201, $byEmail['a@example.net']);
        self::assertSame(202, $byEmail['c@example.net']);

        $confirmedOnly = $repo->forEvents([201, 202, 203], [Status::Confirmed]);
        self::assertCount(2, $confirmedOnly);

        self::assertSame([], $repo->forEvents([], [Status::Confirmed]));
    }
}
