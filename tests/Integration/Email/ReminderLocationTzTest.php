<?php

declare(strict_types=1);

namespace DpEvents\Tests\Integration\Email;

use DpEvents\Database\Schema;
use DpEvents\Email\InviteService;
use DpEvents\Email\Mailer;
use DpEvents\PostType\EventMeta;
use DpEvents\PostType\SessionRepository;
use DpEvents\Registration\Registration;
use DpEvents\Registration\Status;
use WP_UnitTestCase;

final class ReminderLocationTzTest extends WP_UnitTestCase
{
    /** @var callable|null */
    private $fromFilter = null;

    public function set_up(): void
    {
        parent::set_up();
        Schema::install();
        update_option('time_format', 'H:i');
        $this->fromFilter = static fn () => 'noreply@example.com';
        add_filter('wp_mail_from', $this->fromFilter);
    }

    public function tear_down(): void
    {
        if ($this->fromFilter !== null) {
            remove_filter('wp_mail_from', $this->fromFilter);
            $this->fromFilter = null;
        }
        parent::tear_down();
    }

    public function test_reminder_renders_session_time_in_event_timezone_not_utc(): void
    {
        $event = self::factory()->post->create([
            'post_type' => 'dp_event', 'post_status' => 'publish',
            'post_title' => 'Summit', 'post_content' => 'Body',
        ]);
        update_post_meta($event, EventMeta::TIMEZONE, 'Australia/Melbourne');
        (new SessionRepository())->replaceForEvent($event, [
            ['starts_at' => '2026-09-01 23:00:00', 'ends_at' => '2026-09-02 01:00:00', 'location' => ''],
        ]); // 23:00 UTC == 09:00 next day AEST (+10)

        reset_phpmailer_instance();
        $reg = new Registration(1, $event, Status::Confirmed, 'A', 'B', 'a@example.net', 0, str_repeat('a', 64), false);
        (new InviteService(new Mailer(), new SessionRepository()))->sendReminder($reg);

        $body = tests_retrieve_phpmailer_instance()->get_sent()->body;
        self::assertStringContainsString('09:00', $body);                 // local AEST time
        self::assertStringContainsString('Australia/Melbourne', $body);   // timezone label
        self::assertStringNotContainsString('23:00:00 UTC', $body);       // not the raw UTC string
        self::assertStringNotContainsString('23:00 UTC', $body);
    }
}
