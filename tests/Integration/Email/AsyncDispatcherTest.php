<?php

declare(strict_types=1);

namespace DpEvents\Tests\Integration\Email;

use DpEvents\Database\Schema;
use DpEvents\Email\AsyncDispatcher;
use DpEvents\PostType\SessionRepository;
use DpEvents\Registration\RegistrationRepository;
use DpEvents\Registration\Status;
use WP_UnitTestCase;

final class AsyncDispatcherTest extends WP_UnitTestCase
{
    /** @var callable|null */
    private $fromFilter = null;

    public function set_up(): void
    {
        parent::set_up();
        // wp-env test domain is 'localhost:8889', which makes the default From
        // address 'wordpress@localhost' — PHPMailer rejects that as invalid.
        // Override to a real-looking domain so preSend() succeeds.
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

    public function test_confirmation_email_sent_inline_on_registered(): void
    {
        Schema::install();
        $eventId = self::factory()->post->create(['post_type' => 'dp_event', 'post_title' => 'Welding 101']);
        (new SessionRepository())->replaceForEvent($eventId, [
            ['starts_at' => '2026-06-01 09:00:00', 'ends_at' => '2026-06-01 10:00:00', 'location' => 'Room A'],
        ]);
        $regId = (new RegistrationRepository())->upsert($eventId, [
            'status' => Status::Confirmed, 'first_name' => 'Ada', 'last_name' => 'L',
            'email' => 'ada@example.com', 'user_id' => 0,
        ]);

        reset_phpmailer_instance();
        AsyncDispatcher::onRegistered($regId, $eventId, Status::Confirmed->value);
        $sent = tests_retrieve_phpmailer_instance()->mock_sent;

        self::assertNotEmpty($sent, 'a confirmation email should be sent inline');
        self::assertStringContainsString('Welding 101', $sent[0]['subject']);
    }

    public function test_mail_failure_does_not_throw(): void
    {
        // A throwing handler on wp_mail must not bubble out of onRegistered.
        Schema::install();
        $eventId = self::factory()->post->create(['post_type' => 'dp_event', 'post_title' => 'X']);
        $regId = (new RegistrationRepository())->upsert($eventId, [
            'status' => Status::Confirmed, 'first_name' => 'Bo', 'last_name' => 'B',
            'email' => 'bo@example.com', 'user_id' => 0,
        ]);

        $thrower = static function (): void {
            throw new \RuntimeException('mail boom');
        };
        add_action('phpmailer_init', $thrower);
        try {
            AsyncDispatcher::onRegistered($regId, $eventId, Status::Confirmed->value); // must NOT throw
            $this->addToAssertionCount(1);
        } finally {
            remove_action('phpmailer_init', $thrower);
        }
    }
}
