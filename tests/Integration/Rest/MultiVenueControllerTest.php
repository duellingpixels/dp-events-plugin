<?php
declare(strict_types=1);
namespace DpEvents\Tests\Integration\Rest;

use DpEvents\Database\Schema;
use DpEvents\PostType\EventMeta;
use DpEvents\Registration\CapacityRepository;
use WP_REST_Request;
use WP_UnitTestCase;

final class MultiVenueControllerTest extends WP_UnitTestCase
{
    public function setUp(): void { parent::setUp(); Schema::install(); do_action('rest_api_init'); }

    public function test_returns_per_child_capacity_for_published_children_plus_nonce(): void
    {
        $parent = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($parent, EventMeta::IS_PARENT, '1');
        $syd = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($syd, EventMeta::PARENT_EVENT, (string) $parent);
        update_post_meta($syd, EventMeta::LOCATION_ORDER, '1');
        (new CapacityRepository())->setCapacity($syd, 50);
        $draft = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'draft']);
        update_post_meta($draft, EventMeta::PARENT_EVENT, (string) $parent);

        $req = new WP_REST_Request('GET', "/dp-events/v1/multivenue/{$parent}/capacity");
        $res = rest_get_server()->dispatch($req);
        self::assertSame(200, $res->get_status());
        $data = $res->get_data();
        self::assertArrayHasKey('nonce', $data);
        self::assertCount(1, $data['locations']); // draft excluded
        self::assertSame($syd, $data['locations'][0]['event_id']);
        self::assertSame(50, $data['locations'][0]['spots_left']);
    }
}
