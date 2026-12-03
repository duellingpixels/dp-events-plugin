<?php

declare(strict_types=1);

namespace DpEvents\Tests\Integration\Rest;

use DpEvents\Database\Schema;
use DpEvents\PostType\EventMeta;
use DpEvents\Registration\CapacityRepository;
use DpEvents\Registration\RegistrationRepository;
use DpEvents\Rest\RegisterController;
use WP_REST_Request;
use WP_REST_Server;
use WP_UnitTestCase;

final class RegisterControllerTest extends WP_UnitTestCase
{
    private int $eventId = 0;

    public function set_up(): void
    {
        parent::set_up();
        Schema::install();
        global $wp_rest_server;
        $wp_rest_server = new WP_REST_Server();
        do_action('rest_api_init');
        (new RegisterController())->registerRoutes();

        $this->eventId = self::factory()->post->create(['post_type' => 'dp_event', 'post_title' => 'E']);
        update_post_meta($this->eventId, EventMeta::REGISTRATION_OPEN, '1');
        (new CapacityRepository())->setCapacity($this->eventId, 2);
    }

    private function post(array $body): WP_REST_Request
    {
        $request = new WP_REST_Request('POST', '/dp-events/v1/register');
        $request->set_header('X-WP-Nonce', wp_create_nonce('wp_rest'));
        $request->set_body_params($body);

        return $request;
    }

    public function test_successful_registration_is_confirmed(): void
    {
        $request = $this->post([
            'event_id' => $this->eventId,
            'first_name' => 'Ada', 'last_name' => 'L', 'email' => 'ada@example.com',
            'subscribe' => false, 'hp' => '', 'answers' => [],
        ]);
        $data = rest_get_server()->dispatch($request)->get_data();
        self::assertSame('confirmed', $data['outcome']);
        self::assertNotNull((new RegistrationRepository())->findActiveByEmail($this->eventId, 'ada@example.com'));
    }

    public function test_honeypot_rejects_silently(): void
    {
        $request = $this->post([
            'event_id' => $this->eventId,
            'first_name' => 'Bot', 'last_name' => '', 'email' => 'bot@example.com',
            'subscribe' => false, 'hp' => 'i-am-a-bot', 'answers' => [],
        ]);
        $response = rest_get_server()->dispatch($request);
        self::assertSame(422, $response->get_status());
        self::assertNull((new RegistrationRepository())->findActiveByEmail($this->eventId, 'bot@example.com'));
    }

    public function test_invalid_email_is_rejected(): void
    {
        $request = $this->post([
            'event_id' => $this->eventId,
            'first_name' => 'Ada', 'last_name' => '', 'email' => 'not-an-email',
            'subscribe' => false, 'hp' => '', 'answers' => [],
        ]);
        self::assertSame(422, rest_get_server()->dispatch($request)->get_status());
    }

    public function test_subscribe_flag_triggers_newsletter_hook(): void
    {
        $subscribed = [];
        add_action('dp_events_registered', function ($id, $eventId) use (&$subscribed): void {
            $subscribed[] = $id;
        }, 10, 2);

        $request = $this->post([
            'event_id' => $this->eventId,
            'first_name' => 'Ada', 'last_name' => '', 'email' => 'ada2@example.com',
            'subscribe' => true, 'hp' => '', 'answers' => [],
        ]);
        rest_get_server()->dispatch($request);
        self::assertNotEmpty($subscribed);
    }
}
