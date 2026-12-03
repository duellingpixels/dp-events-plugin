<?php
declare(strict_types=1);
namespace DpEvents\Tests\Integration\Rest;

use DpEvents\PostType\EventMeta;
use WP_REST_Request;
use WP_UnitTestCase;

final class RegisterHardeningTest extends WP_UnitTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        do_action('rest_api_init');
    }

    private function post(array $params): \WP_REST_Response
    {
        $req = new WP_REST_Request('POST', '/dp-events/v1/register');
        $req->set_header('X-WP-Nonce', wp_create_nonce('wp_rest'));
        foreach ($params as $k => $v) {
            $req->set_param($k, $v);
        }
        return rest_get_server()->dispatch($req);
    }

    public function test_rejects_registration_against_parent_container(): void
    {
        $parent = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($parent, EventMeta::IS_PARENT, '1');
        update_post_meta($parent, EventMeta::REGISTRATION_OPEN, '1');
        $res = $this->post(['event_id' => $parent, 'first_name' => 'A', 'email' => 'a@example.net']);
        self::assertSame(422, $res->get_status());
        self::assertSame('is_parent', $res->get_data()['error']);
    }

    public function test_rejects_child_not_belonging_to_declared_parent(): void
    {
        $parentA = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($parentA, EventMeta::IS_PARENT, '1');
        $child = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($child, EventMeta::PARENT_EVENT, (string) $parentA);
        update_post_meta($child, EventMeta::REGISTRATION_OPEN, '1');
        $res = $this->post(['event_id' => $child, 'parent_id' => $parentA + 999,
            'first_name' => 'A', 'email' => 'a@example.net']);
        self::assertSame(422, $res->get_status());
        self::assertSame('bad_parent', $res->get_data()['error']);
    }

    public function test_rejects_after_close_date(): void
    {
        $event = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($event, EventMeta::REGISTRATION_OPEN, '1');
        update_post_meta($event, EventMeta::CLOSE_DATE, gmdate('Y-m-d H:i:s', time() - 3600));
        $res = $this->post(['event_id' => $event, 'first_name' => 'A', 'email' => 'a@example.net']);
        self::assertSame(422, $res->get_status());
        self::assertSame('closed', $res->get_data()['error']);
    }
}
