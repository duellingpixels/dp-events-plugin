<?php

declare(strict_types=1);

namespace DpEvents\Tests\Integration\Email;

use DpEvents\Database\Schema;
use DpEvents\Email\Jobs;
use DpEvents\PostType\SessionRepository;
use DpEvents\Registration\RegistrationRepository;
use DpEvents\Registration\Status;
use WP_UnitTestCase;

final class ReminderSchedulerTest extends WP_UnitTestCase
{
    public function test_reminder_batch_targets_only_confirmed(): void
    {
        Schema::install();
        $eventId = self::factory()->post->create(['post_type' => 'dp_event']);
        (new SessionRepository())->replaceForEvent($eventId, [
            ['starts_at' => '2030-06-01 09:00:00', 'ends_at' => '2030-06-01 10:00:00', 'location' => ''],
        ]);
        $repo = new RegistrationRepository();
        $repo->upsert($eventId, ['status' => Status::Confirmed, 'first_name' => 'A', 'last_name' => '', 'email' => 'a@example.com', 'user_id' => 0]);
        $repo->upsert($eventId, ['status' => Status::Waitlisted, 'first_name' => 'B', 'last_name' => '', 'email' => 'b@example.com', 'user_id' => 0]);

        $sent = [];
        add_filter('dp_events_test_capture_reminder', static function ($carry, $registration) use (&$sent) {
            $sent[] = $registration->email;

            return $carry;
        }, 10, 2);

        Jobs::runReminderBatch($eventId, 0);

        self::assertSame(['a@example.com'], $sent);
    }
}
