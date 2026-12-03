<?php

declare(strict_types=1);

namespace DpEvents\Tests\Integration\Email;

use DpEvents\Database\Schema;
use DpEvents\Email\InviteService;
use DpEvents\Email\Mailer;
use DpEvents\PostType\SessionRepository;
use DpEvents\Registration\Registration;
use DpEvents\Registration\Status;
use WP_UnitTestCase;

final class EmptyScheduleTest extends WP_UnitTestCase
{
    /** @var callable|null */
    private $fromFilter = null;

    public function set_up(): void
    {
        parent::set_up();
        Schema::install();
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

    private function reg(int $eventId): Registration
    {
        return new Registration(1, $eventId, Status::Confirmed, 'A', 'B', 'a@example.net', 0, str_repeat('a', 64), false);
    }

    public function test_no_ics_attached_when_no_sessions(): void
    {
        $event = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish', 'post_title' => 'E']);
        reset_phpmailer_instance();
        (new InviteService(new Mailer(), new SessionRepository()))->sendConfirmation($this->reg($event));
        $mailer = tests_retrieve_phpmailer_instance();
        $attachments = $mailer->getAttachments();
        self::assertEmpty($attachments, 'No .ics should be attached when there is no schedule');
    }

    public function test_ics_attached_when_sessions_present(): void
    {
        $event = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish', 'post_title' => 'E']);
        (new SessionRepository())->replaceForEvent($event, [
            ['starts_at' => '2026-09-01 09:00:00', 'ends_at' => '2026-09-01 10:00:00', 'location' => ''],
        ]);
        reset_phpmailer_instance();
        (new InviteService(new Mailer(), new SessionRepository()))->sendConfirmation($this->reg($event));
        $mailer = tests_retrieve_phpmailer_instance();
        $attachments = $mailer->getAttachments();
        self::assertNotEmpty($attachments, 'A .ics should be attached when a schedule exists');
    }
}
