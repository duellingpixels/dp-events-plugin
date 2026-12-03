<?php
declare(strict_types=1);
namespace DpEvents\Tests\Integration\Admin;

use DpEvents\Admin\EventMetaBoxes;
use DpEvents\Database\Schema;
use DpEvents\PostType\EventMeta;
use WP_UnitTestCase;

final class SaveLocationMetaTest extends WP_UnitTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        Schema::install();
    }

    public function test_saves_location_fields(): void
    {
        $event = self::factory()->post->create(['post_type' => 'dp_event']);
        EventMetaBoxes::saveFromArray($event, [
            'dp_capacity' => '0',
            'dp_location_type' => 'online',
            'dp_location_address' => '123 King St',
            'dp_location_join_url' => 'https://meet.example/x',
            'dp_location_details' => '<p>Bring ID</p><script>bad()</script>',
            'dp_location_tag' => 'summit-online',
            'dp_timezone' => 'Australia/Perth',
            'dp_allow_waitlist' => '0',
            'dp_location_order' => '2',
        ]);
        self::assertSame('online', EventMeta::locationType($event));
        self::assertSame('123 King St', EventMeta::locationAddress($event));
        self::assertSame('https://meet.example/x', EventMeta::locationJoinUrl($event));
        self::assertStringContainsString('Bring ID', EventMeta::locationDetails($event));
        self::assertStringNotContainsString('<script>', EventMeta::locationDetails($event));
        self::assertSame('summit-online', EventMeta::locationTag($event));
        self::assertSame('Australia/Perth', EventMeta::timezone($event));
        self::assertFalse(EventMeta::allowWaitlist($event));
        self::assertSame(2, EventMeta::locationOrder($event));
    }

    public function test_saves_landing_url_sanitised(): void
    {
        $event = self::factory()->post->create(['post_type' => 'dp_event']);
        EventMetaBoxes::saveFromArray($event, [
            'dp_capacity' => '0',
            'dp_landing_url' => 'https://promo.example/example-event',
        ]);
        self::assertSame('https://promo.example/example-event', EventMeta::landingUrl($event));
    }

    public function test_landing_url_defaults_empty(): void
    {
        $event = self::factory()->post->create(['post_type' => 'dp_event']);
        self::assertSame('', EventMeta::landingUrl($event));
    }
}
