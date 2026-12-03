<?php
declare(strict_types=1);
namespace DpEvents\Tests\Integration\Rest;

use DpEvents\Database\Schema;
use DpEvents\PostType\EventMeta;
use DpEvents\Registration\CapacityRepository;
use WP_REST_Request;
use WP_UnitTestCase;

final class RegisterFullResponseTest extends WP_UnitTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        Schema::install();
        do_action('rest_api_init');
    }

    public function test_full_waitlist_off_returns_422_full(): void
    {
        $event = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($event, EventMeta::REGISTRATION_OPEN, '1');
        update_post_meta($event, EventMeta::ALLOW_WAITLIST, '0');
        (new CapacityRepository())->setCapacity($event, 1);

        $send = function (string $email) use ($event) {
            $req = new WP_REST_Request('POST', '/dp-events/v1/register');
            $req->set_header('X-WP-Nonce', wp_create_nonce('wp_rest'));
            foreach (['event_id' => $event, 'first_name' => 'A', 'email' => $email] as $k => $v) {
                $req->set_param($k, $v);
            }
            return rest_get_server()->dispatch($req);
        };
        $send('one@example.net');
        $res = $send('two@example.net');
        self::assertSame(422, $res->get_status());
        self::assertSame('full', $res->get_data()['outcome'] ?? $res->get_data()['error']);
    }
}
