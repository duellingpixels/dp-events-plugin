<?php

declare(strict_types=1);

namespace DpEvents\Tests\Integration\PostType;

use DpEvents\PostType\EventPostType;
use WP_UnitTestCase;

final class EventPostTypeTest extends WP_UnitTestCase
{
    public function test_registers_dp_event_post_type(): void
    {
        EventPostType::register();
        self::assertTrue(post_type_exists('dp_event'));
    }

    public function test_uses_custom_capability_type(): void
    {
        EventPostType::register();
        $object = get_post_type_object('dp_event');
        self::assertSame('dp_event', $object->capability_type);
        self::assertTrue($object->map_meta_cap);
    }

    public function test_prose_editor_is_disabled(): void
    {
        EventPostType::register();
        self::assertFalse(post_type_supports('dp_event', 'editor'));
        self::assertTrue(post_type_supports('dp_event', 'title'));
        self::assertTrue(post_type_supports('dp_event', 'thumbnail'));
    }
}
