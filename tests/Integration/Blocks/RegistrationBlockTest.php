<?php

declare(strict_types=1);

namespace DpEvents\Tests\Integration\Blocks;

use DpEvents\Blocks\RegistrationBlock;
use DpEvents\Database\Schema;
use DpEvents\PostType\EventMeta;
use DpEvents\PostType\SessionRepository;
use DpEvents\Registration\CapacityRepository;
use WP_UnitTestCase;

final class RegistrationBlockTest extends WP_UnitTestCase
{
    public function test_renders_form_with_spots_left(): void
    {
        Schema::install();
        unregister_block_type('dp-events/registration');
        RegistrationBlock::register();
        $eventId = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($eventId, EventMeta::REGISTRATION_OPEN, '1');
        (new CapacityRepository())->setCapacity($eventId, 5);

        $html = do_blocks('<!-- wp:dp-events/registration {"eventId":' . $eventId . '} /-->');

        self::assertStringContainsString('dp-events-registration', $html);
        self::assertStringContainsString('name="email"', $html);
        self::assertStringContainsString('5 spots left', $html);
    }

    public function test_renders_a_valid_wp_rest_nonce_data_attribute(): void
    {
        Schema::install();
        unregister_block_type('dp-events/registration');
        RegistrationBlock::register();
        $eventId = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($eventId, EventMeta::REGISTRATION_OPEN, '1');
        (new CapacityRepository())->setCapacity($eventId, 5);

        $html = do_blocks('<!-- wp:dp-events/registration {"eventId":' . $eventId . '} /-->');

        self::assertSame(1, preg_match('/data-nonce="([a-f0-9]+)"/', $html, $m), 'block must output a data-nonce attribute');
        self::assertNotFalse(wp_verify_nonce($m[1], 'wp_rest'), 'the rendered nonce must validate as a wp_rest nonce');
    }

    private function makeEvent(string $title = 'Welding 101'): int
    {
        Schema::install();
        unregister_block_type('dp-events/registration');
        RegistrationBlock::register();
        $eventId = self::factory()->post->create([
            'post_type' => 'dp_event',
            'post_status' => 'publish',
            'post_title' => $title,
            'post_content' => '',
        ]);
        update_post_meta($eventId, EventMeta::REGISTRATION_OPEN, '1');
        (new CapacityRepository())->setCapacity($eventId, 5);

        return $eventId;
    }

    public function test_shows_title_and_sessions_when_enabled(): void
    {
        $eventId = $this->makeEvent();
        (new SessionRepository())->replaceForEvent($eventId, [
            ['starts_at' => '2026-07-01 09:00:00', 'ends_at' => '2026-07-01 10:00:00', 'location' => 'Room A'],
        ]);

        $html = do_blocks('<!-- wp:dp-events/registration {"eventId":' . $eventId . ',"showTitle":true,"showSessions":true} /-->');

        self::assertStringContainsString('dp-events-title', $html);
        self::assertStringContainsString('Welding 101', $html);
        self::assertStringContainsString('dp-events-sessions', $html);
        self::assertStringContainsString('Room A', $html);
        self::assertStringContainsString('2026', $html);
    }

    public function test_hides_title_and_sessions_when_disabled(): void
    {
        $eventId = $this->makeEvent();
        (new SessionRepository())->replaceForEvent($eventId, [
            ['starts_at' => '2026-07-01 09:00:00', 'ends_at' => '2026-07-01 10:00:00', 'location' => 'Room A'],
        ]);

        $html = do_blocks('<!-- wp:dp-events/registration {"eventId":' . $eventId . ',"showTitle":false,"showSessions":false} /-->');

        self::assertStringNotContainsString('dp-events-title', $html);
        self::assertStringNotContainsString('dp-events-sessions', $html);
        self::assertStringNotContainsString('Room A', $html);
    }

    public function test_shows_description_when_enabled_and_nonempty(): void
    {
        $eventId = $this->makeEvent();
        wp_update_post(['ID' => $eventId, 'post_content' => 'Great welding event']);

        $html = do_blocks('<!-- wp:dp-events/registration {"eventId":' . $eventId . ',"showDescription":true} /-->');

        self::assertStringContainsString('dp-events-description', $html);
        self::assertStringContainsString('Great welding event', $html);
    }

    public function test_no_description_wrapper_when_content_empty(): void
    {
        $eventId = $this->makeEvent();

        $html = do_blocks('<!-- wp:dp-events/registration {"eventId":' . $eventId . ',"showDescription":true} /-->');

        self::assertStringNotContainsString('dp-events-description', $html);
    }

    public function test_description_does_not_render_nested_block(): void
    {
        $eventId = $this->makeEvent();
        wp_update_post([
            'ID' => $eventId,
            'post_content' => 'Hello <!-- wp:dp-events/registration {"eventId":' . $eventId . '} /--> World',
        ]);

        $html = do_blocks('<!-- wp:dp-events/registration {"eventId":' . $eventId . ',"showDescription":true} /-->');

        self::assertStringContainsString('Hello', $html);
        self::assertStringContainsString('World', $html);
        self::assertSame(1, substr_count($html, 'data-role="form"'));
        self::assertStringNotContainsString('wp:dp-events/registration', $html);
    }

    public function test_no_image_markup_when_event_has_no_thumbnail(): void
    {
        $eventId = $this->makeEvent();

        $html = do_blocks('<!-- wp:dp-events/registration {"eventId":' . $eventId . ',"showImage":true} /-->');

        self::assertStringNotContainsString('dp-events-image', $html);
    }

    public function test_prefills_email_for_logged_in_front_end_visitor(): void
    {
        $eventId = $this->makeEvent();
        $userId = self::factory()->user->create([
            'role' => 'subscriber',
            'user_email' => 'visitor@example.com',
            'first_name' => 'Vee',
        ]);
        wp_set_current_user($userId);

        // Front-end render (REST_REQUEST is not defined in this context).
        $html = do_blocks('<!-- wp:dp-events/registration {"eventId":' . $eventId . '} /-->');

        self::assertStringContainsString('value="visitor@example.com"', $html);
        self::assertStringContainsString('value="Vee"', $html);
    }

    public function test_shows_spots_count_when_show_spots_enabled(): void
    {
        $eventId = $this->makeEvent();

        $html = do_blocks('<!-- wp:dp-events/registration {"eventId":' . $eventId . ',"showSpots":true} /-->');

        self::assertStringContainsString('spots left', $html);
        self::assertStringContainsString('data-show-spots="1"', $html);
    }

    public function test_hides_spots_count_when_show_spots_disabled(): void
    {
        $eventId = $this->makeEvent();

        $html = do_blocks('<!-- wp:dp-events/registration {"eventId":' . $eventId . ',"showSpots":false} /-->');

        self::assertStringNotContainsString('spots left', $html);
        self::assertStringContainsString('dp-events-status', $html);
        self::assertStringContainsString('data-show-spots="0"', $html);
    }

    public function test_full_message_shows_even_when_spots_hidden(): void
    {
        $eventId = $this->makeEvent();
        $cap = new CapacityRepository();
        $cap->setCapacity($eventId, 1);
        self::assertTrue($cap->claimConfirmedSpot($eventId));

        $html = do_blocks('<!-- wp:dp-events/registration {"eventId":' . $eventId . ',"showSpots":false} /-->');

        self::assertStringContainsString('This event is full', $html);
        self::assertStringNotContainsString('spots left', $html);
    }

    public function test_preview_context_suppresses_prefill(): void
    {
        $eventId = $this->makeEvent();
        $userId = self::factory()->user->create([
            'role' => 'subscriber',
            'user_email' => 'visitor@example.com',
            'first_name' => 'Vee',
        ]);
        wp_set_current_user($userId);

        add_filter('dp_events_is_preview', '__return_true');
        $html = do_blocks('<!-- wp:dp-events/registration {"eventId":' . $eventId . '} /-->');
        remove_filter('dp_events_is_preview', '__return_true');

        self::assertStringNotContainsString('value="visitor@example.com"', $html);
        self::assertStringNotContainsString('value="Vee"', $html);
    }
}
