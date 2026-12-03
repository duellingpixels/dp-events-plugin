<?php
declare(strict_types=1);
namespace DpEvents\Tests\Integration\Admin;

use DpEvents\Admin\EventMetaBoxes;
use DpEvents\PostType\EventMeta;
use DpEvents\PostType\SessionRepository;
use WP_UnitTestCase;

final class ParentSessionsTest extends WP_UnitTestCase
{
    public function test_parent_event_persists_its_sessions(): void
    {
        $parent = self::factory()->post->create(['post_type' => 'dp_event']);
        update_post_meta($parent, EventMeta::IS_PARENT, '1');
        EventMetaBoxes::saveFromArray($parent, [
            'dp_capacity' => '0',
            'dp_is_parent' => '1',
            'dp_sessions' => [
                ['starts_at' => '2026-09-01T09:00', 'ends_at' => '2026-09-01T10:00', 'location' => 'Shared'],
            ],
        ]);
        $sessions = (new SessionRepository())->forEvent($parent);
        self::assertCount(1, $sessions);
        self::assertSame('Shared', $sessions[0]->location);
    }
}
