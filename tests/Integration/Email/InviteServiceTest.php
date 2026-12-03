<?php

declare(strict_types=1);

namespace DpEvents\Tests\Integration\Email;

use DpEvents\Database\Schema;
use DpEvents\Email\InviteService;
use DpEvents\Email\Mailer;
use DpEvents\PostType\SessionRepository;
use DpEvents\Registration\RegistrationRepository;
use DpEvents\Registration\Status;
use WP_UnitTestCase;

final class InviteServiceTest extends WP_UnitTestCase
{
    /** @var callable|null */
    private $fromFilter = null;

    public function set_up(): void
    {
        parent::set_up();
        // wp-env test domain is 'localhost:8889', which makes the default From address
        // 'wordpress@localhost' — PHPMailer rejects that as invalid. Override to a real-looking
        // domain so the send succeeds. (In production the newsletter plugin supplies the sender.)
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

    public function test_sends_confirmation_with_ics_attachment_and_cleans_up(): void
    {
        Schema::install();
        $eventId = self::factory()->post->create(['post_type' => 'dp_event', 'post_title' => 'Welding 101']);
        (new SessionRepository())->replaceForEvent($eventId, [
            ['starts_at' => '2026-06-01 09:00:00', 'ends_at' => '2026-06-01 10:00:00', 'location' => 'Room A'],
        ]);
        $registrations = new RegistrationRepository();
        $regId = $registrations->upsert($eventId, [
            'status' => Status::Confirmed, 'first_name' => 'Ada', 'last_name' => 'L',
            'email' => 'ada@example.com', 'user_id' => 0,
        ]);

        reset_phpmailer_instance();
        $invite = new InviteService(new Mailer(), new SessionRepository());
        $invite->sendConfirmation($registrations->get($regId));

        $mailer = tests_retrieve_phpmailer_instance();
        $sent = $mailer->mock_sent;

        self::assertCount(1, $sent);
        self::assertSame('ada@example.com', $sent[0]['to'][0][0]);
        self::assertStringContainsString('Welding 101', $sent[0]['subject']);
        // Body has the add-to-calendar links and the cancel link:
        self::assertStringContainsString('calendar.google.com', $sent[0]['body']);
        self::assertStringContainsString('dp_events_cancel', $sent[0]['body']);

        // The .ics was attached from the system temp dir (proves we did NOT use the admin-only
        // wp_tempnam path), and was cleaned up after sending (no temp-file leak).
        $attachments = $mailer->getAttachments();
        self::assertNotEmpty($attachments, 'the confirmation must carry an .ics attachment');
        $icsPath = $attachments[0][0];
        self::assertStringEndsWith('.ics', $icsPath);
        self::assertStringStartsWith(get_temp_dir(), $icsPath);
        self::assertFileDoesNotExist($icsPath);
    }
}
