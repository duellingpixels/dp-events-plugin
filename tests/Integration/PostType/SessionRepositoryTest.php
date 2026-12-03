<?php

declare(strict_types=1);

namespace DpEvents\Tests\Integration\PostType;

use DpEvents\Database\Schema;
use DpEvents\PostType\SessionRepository;
use WP_UnitTestCase;

final class SessionRepositoryTest extends WP_UnitTestCase
{
    public function test_replace_then_read_back_in_order(): void
    {
        Schema::install();
        $repo = new SessionRepository();
        $eventId = self::factory()->post->create(['post_type' => 'dp_event']);

        $repo->replaceForEvent($eventId, [
            ['starts_at' => '2026-06-02 09:00:00', 'ends_at' => '2026-06-02 10:00:00', 'location' => 'Room B'],
            ['starts_at' => '2026-06-01 09:00:00', 'ends_at' => '2026-06-01 10:00:00', 'location' => 'Room A'],
        ]);

        $sessions = $repo->forEvent($eventId);
        self::assertCount(2, $sessions);
        self::assertSame('2026-06-01 09:00:00', $sessions[0]->startsAtUtc); // ordered by start
        self::assertSame('Room A', $sessions[0]->location);
    }

    public function test_first_session_start(): void
    {
        Schema::install();
        $repo = new SessionRepository();
        $eventId = self::factory()->post->create(['post_type' => 'dp_event']);
        $repo->replaceForEvent($eventId, [
            ['starts_at' => '2026-06-02 09:00:00', 'ends_at' => '2026-06-02 10:00:00', 'location' => ''],
            ['starts_at' => '2026-06-01 09:00:00', 'ends_at' => '2026-06-01 10:00:00', 'location' => ''],
        ]);
        self::assertSame('2026-06-01 09:00:00', $repo->firstStartUtc($eventId));
    }
}
