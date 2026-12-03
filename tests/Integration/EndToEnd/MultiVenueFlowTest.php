<?php
declare(strict_types=1);
namespace DpEvents\Tests\Integration\EndToEnd;

use DpEvents\Database\Schema;
use DpEvents\PostType\EventMeta;
use DpEvents\Registration\CapacityRepository;
use DpEvents\Registration\RegistrationRepository;
use DpEvents\Registration\Status;
use WP_REST_Request;
use WP_UnitTestCase;

final class MultiVenueFlowTest extends WP_UnitTestCase
{
    public function setUp(): void { parent::setUp(); Schema::install(); do_action('rest_api_init'); }

    public function test_register_against_one_location_records_against_that_child(): void
    {
        $parent = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($parent, EventMeta::IS_PARENT, '1');
        $syd = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($syd, EventMeta::PARENT_EVENT, (string) $parent);
        update_post_meta($syd, EventMeta::REGISTRATION_OPEN, '1');
        update_post_meta($syd, EventMeta::LOCATION_TAG, 'summit-syd');
        (new CapacityRepository())->setCapacity($syd, 50);

        $req = new WP_REST_Request('POST', '/dp-events/v1/register');
        $req->set_header('X-WP-Nonce', wp_create_nonce('wp_rest'));
        foreach (['event_id' => $syd, 'parent_id' => $parent, 'first_name' => 'A',
            'email' => 'a@example.net', 'subscribe' => ''] as $k => $v) {
            $req->set_param($k, $v);
        }
        $res = rest_get_server()->dispatch($req);
        self::assertSame(200, $res->get_status());
        self::assertSame('confirmed', $res->get_data()['outcome']);

        $reg = (new RegistrationRepository())->findActiveByEmail($syd, 'a@example.net');
        self::assertNotNull($reg);
        self::assertSame($syd, $reg->eventId);
        self::assertSame(Status::Confirmed, $reg->status);
    }
}
