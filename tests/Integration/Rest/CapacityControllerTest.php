<?php

declare(strict_types=1);

namespace DpEvents\Tests\Integration\Rest;

use DpEvents\Database\Schema;
use DpEvents\PostType\EventMeta;
use DpEvents\Registration\CapacityRepository;
use DpEvents\Rest\CapacityController;
use WP_REST_Request;
use WP_REST_Server;
use WP_UnitTestCase;

final class CapacityControllerTest extends WP_UnitTestCase
{
    public function set_up(): void
    {
        parent::set_up();
        Schema::install();
        global $wp_rest_server;
        $wp_rest_server = new WP_REST_Server();
        do_action('rest_api_init');
        (new CapacityController())->registerRoutes();
    }

    public function test_returns_live_state_and_a_nonce(): void
    {
        $eventId = self::factory()->post->create(['post_type' => 'dp_event']);
        update_post_meta($eventId, EventMeta::REGISTRATION_OPEN, '1');
        $capacity = new CapacityRepository();
        $capacity->setCapacity($eventId, 3);
        $capacity->claimConfirmedSpot($eventId);

        $request = new WP_REST_Request('GET', "/dp-events/v1/events/{$eventId}/capacity");
        $response = rest_get_server()->dispatch($request);
        $data = $response->get_data();

        self::assertSame(200, $response->get_status());
        self::assertSame(3, $data['capacity']);
        self::assertSame(1, $data['confirmed_count']);
        self::assertSame(2, $data['spots_left']);
        self::assertSame('open', $data['state']);
        self::assertNotEmpty($data['nonce']);
    }

    public function test_full_event_reports_full_state(): void
    {
        $eventId = self::factory()->post->create(['post_type' => 'dp_event']);
        update_post_meta($eventId, EventMeta::REGISTRATION_OPEN, '1');
        $capacity = new CapacityRepository();
        $capacity->setCapacity($eventId, 1);
        $capacity->claimConfirmedSpot($eventId);

        $request = new WP_REST_Request('GET', "/dp-events/v1/events/{$eventId}/capacity");
        $data = rest_get_server()->dispatch($request)->get_data();
        self::assertSame('full', $data['state']);
        self::assertSame(0, $data['spots_left']);
    }
}
