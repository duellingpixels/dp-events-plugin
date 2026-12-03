<?php

declare(strict_types=1);

namespace DpEvents\Tests\Integration\Admin;

use DpEvents\Admin\EventMetaBoxes;
use DpEvents\Database\Schema;
use DpEvents\PostType\EventMeta;
use DpEvents\PostType\SessionRepository;
use DpEvents\Registration\CapacityRepository;
use WP_UnitTestCase;

final class EventMetaBoxesSaveTest extends WP_UnitTestCase
{
    public function test_save_persists_sessions_capacity_and_questions(): void
    {
        Schema::install();
        $eventId = self::factory()->post->create(['post_type' => 'dp_event']);

        $payload = [
            'dp_events_meta_nonce' => wp_create_nonce('dp_events_save_event'),
            'dp_capacity' => '25',
            'dp_registration_open' => '1',
            'dp_reminder_offset' => '24',
            'dp_sessions' => [
                ['starts_at' => '2026-06-01T09:00', 'ends_at' => '2026-06-01T10:00', 'location' => 'Room A'],
            ],
            'dp_questions' => [
                ['key' => 'diet', 'label' => 'Diet', 'type' => 'text', 'required' => '1', 'options' => ''],
            ],
        ];

        EventMetaBoxes::saveFromArray($eventId, $payload);

        self::assertSame(25, (new CapacityRepository())->state($eventId)['capacity']);
        self::assertTrue(EventMeta::registrationOpen($eventId));
        self::assertSame(24, EventMeta::reminderOffsetHours($eventId));

        $sessions = (new SessionRepository())->forEvent($eventId);
        self::assertCount(1, $sessions);
        self::assertSame('2026-06-01 09:00:00', $sessions[0]->startsAtUtc); // converted from datetime-local

        $questions = EventMeta::questions($eventId);
        self::assertSame('diet', $questions[0]['key']);
        self::assertTrue($questions[0]['required']);
    }

    public function test_save_persists_require_turnstile_checkbox(): void
    {
        Schema::install();
        $eventId = self::factory()->post->create(['post_type' => 'dp_event']);
        $nonce = wp_create_nonce('dp_events_save_event');

        EventMetaBoxes::saveFromArray($eventId, ['dp_events_meta_nonce' => $nonce, 'dp_require_turnstile' => '1']);
        self::assertTrue(EventMeta::requireTurnstile($eventId));

        // Unchecked checkboxes are absent from the POST → must persist as off.
        EventMetaBoxes::saveFromArray($eventId, ['dp_events_meta_nonce' => $nonce]);
        self::assertFalse(EventMeta::requireTurnstile($eventId));
    }

    public function test_save_persists_and_clears_registration_close_date(): void
    {
        Schema::install();
        $eventId = self::factory()->post->create(['post_type' => 'dp_event']);

        // datetime-local in the site timezone (UTC in the test suite) is stored as UTC 'Y-m-d H:i:s'.
        EventMetaBoxes::saveFromArray($eventId, ['dp_close_date' => '2026-06-01T17:30']);
        self::assertSame('2026-06-01 17:30:00', EventMeta::closeDateUtc($eventId));

        // Unreadable input is stored as "no close date" rather than failing the save.
        EventMetaBoxes::saveFromArray($eventId, ['dp_close_date' => 'not a date']);
        self::assertNull(EventMeta::closeDateUtc($eventId));

        EventMetaBoxes::saveFromArray($eventId, ['dp_close_date' => '2026-06-01T17:30']);
        EventMetaBoxes::saveFromArray($eventId, ['dp_close_date' => '']);
        self::assertNull(EventMeta::closeDateUtc($eventId));
    }

    public function test_save_persists_description_to_post_content(): void
    {
        Schema::install();
        $eventId = self::factory()->post->create(['post_type' => 'dp_event']);

        EventMetaBoxes::saveFromArray($eventId, [
            'dp_description' => '<p>Join us for a <strong>great</strong> series.</p>',
        ]);

        self::assertStringContainsString(
            'Join us for a <strong>great</strong> series.',
            get_post_field('post_content', $eventId)
        );
    }
}
