<?php

declare(strict_types=1);

namespace DpEvents\Tests\Integration\PostType;

use DpEvents\PostType\EventMeta;
use DpEvents\PostType\EventPostType;
use WP_UnitTestCase;

final class ParentMetaRestTest extends WP_UnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        EventPostType::register();
    }

    public function test_is_parent_meta_is_registered_and_rest_visible(): void
    {
        $registered = get_registered_meta_keys('post', EventPostType::SLUG);
        self::assertArrayHasKey(EventMeta::IS_PARENT, $registered);
        self::assertTrue($registered[EventMeta::IS_PARENT]['show_in_rest']);
    }
}
