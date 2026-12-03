<?php

declare(strict_types=1);

namespace DpEvents\Tests\Unit\PostType;

use DpEvents\PostType\EventMeta;
use PHPUnit\Framework\TestCase;

final class EventMetaMultiVenueTest extends TestCase
{
    public function test_constants_exist_with_expected_keys(): void
    {
        self::assertSame('_dp_is_multivenue_parent', EventMeta::IS_PARENT);
        self::assertSame('_dp_parent_event', EventMeta::PARENT_EVENT);
        self::assertSame('_dp_location_type', EventMeta::LOCATION_TYPE);
        self::assertSame('_dp_location_default', EventMeta::LOCATION_DEFAULT);
        self::assertSame('_dp_location_join_url', EventMeta::LOCATION_JOIN_URL);
        self::assertSame('_dp_location_details', EventMeta::LOCATION_DETAILS);
        self::assertSame('_dp_location_tag', EventMeta::LOCATION_TAG);
        self::assertSame('_dp_timezone', EventMeta::TIMEZONE);
        self::assertSame('_dp_allow_waitlist', EventMeta::ALLOW_WAITLIST);
        self::assertSame('_dp_location_order', EventMeta::LOCATION_ORDER);
    }
}
