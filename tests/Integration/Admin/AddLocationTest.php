<?php
declare(strict_types=1);
namespace DpEvents\Tests\Integration\Admin;

use DpEvents\Admin\LocationsHub;
use DpEvents\PostType\EventMeta;
use WP_UnitTestCase;

final class AddLocationTest extends WP_UnitTestCase
{
    public function test_create_child_links_to_parent_with_next_order(): void
    {
        $parent = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($parent, EventMeta::IS_PARENT, '1');

        $childId = LocationsHub::createChild($parent, 'Sydney');
        self::assertGreaterThan(0, $childId);
        self::assertSame($parent, EventMeta::parentEvent($childId));
        self::assertSame('Sydney', get_post($childId)->post_title);
        self::assertSame('draft', get_post($childId)->post_status);
        self::assertSame(1, EventMeta::locationOrder($childId));

        $second = LocationsHub::createChild($parent, 'Melbourne');
        self::assertSame(2, EventMeta::locationOrder($second));
    }
}
