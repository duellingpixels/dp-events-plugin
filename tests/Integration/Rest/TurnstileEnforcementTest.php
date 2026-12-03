<?php
declare(strict_types=1);
namespace DpEvents\Tests\Integration\Rest;

use DpEvents\Database\Schema;
use DpEvents\PostType\EventMeta;
use WP_REST_Request;
use WP_UnitTestCase;

/** Stand-in for DpEvents\Security\Turnstile injected via the dp_events_turnstile_adapter filter. */
final class FakeTurnstileAdapter
{
    public function __construct(private bool $available, private bool $valid)
    {
    }
    public function isAvailable(): bool
    {
        return $this->available;
    }
    public function verify(string $token, ?string $remoteIp = null): bool
    {
        return $this->valid;
    }
}

final class TurnstileEnforcementTest extends WP_UnitTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        Schema::install();
        do_action('rest_api_init');
    }

    public function tearDown(): void
    {
        remove_all_filters('dp_events_turnstile_adapter');
        parent::tearDown();
    }

    private function useAdapter(bool $available, bool $valid): void
    {
        add_filter('dp_events_turnstile_adapter', static fn () => new FakeTurnstileAdapter($available, $valid));
    }

    private function openEvent(bool $requireTurnstile): int
    {
        $event = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($event, EventMeta::REGISTRATION_OPEN, '1');
        if ($requireTurnstile) {
            update_post_meta($event, EventMeta::REQUIRE_TURNSTILE, '1');
        }
        return $event;
    }

    private function register(int $eventId, array $extra = []): \WP_REST_Response
    {
        $req = new WP_REST_Request('POST', '/dp-events/v1/register');
        $req->set_header('X-WP-Nonce', wp_create_nonce('wp_rest'));
        foreach (['event_id' => $eventId, 'first_name' => 'A', 'email' => 'a@example.net'] + $extra as $k => $v) {
            $req->set_param($k, $v);
        }
        return rest_get_server()->dispatch($req);
    }

    public function test_blocks_when_required_available_and_token_invalid(): void
    {
        $this->useAdapter(available: true, valid: false);
        $res = $this->register($this->openEvent(true), ['turnstile_token' => 'bad']);
        self::assertSame(422, $res->get_status());
        self::assertSame('turnstile_failed', $res->get_data()['error']);
    }

    public function test_proceeds_when_required_available_and_token_valid(): void
    {
        $this->useAdapter(available: true, valid: true);
        $res = $this->register($this->openEvent(true), ['turnstile_token' => 'good']);
        self::assertSame(200, $res->get_status());
        self::assertSame('confirmed', $res->get_data()['outcome']);
    }

    public function test_ignored_when_event_does_not_require_it(): void
    {
        // Adapter would fail, but the event doesn't require Turnstile → not enforced.
        $this->useAdapter(available: true, valid: false);
        $res = $this->register($this->openEvent(false), ['turnstile_token' => '']);
        self::assertSame(200, $res->get_status());
        self::assertSame('confirmed', $res->get_data()['outcome']);
    }

    public function test_degrades_when_required_but_adapter_unavailable(): void
    {
        // Required, but Turnstile not configured/available → don't lock registrations out.
        $this->useAdapter(available: false, valid: false);
        $res = $this->register($this->openEvent(true), ['turnstile_token' => '']);
        self::assertSame(200, $res->get_status());
        self::assertSame('confirmed', $res->get_data()['outcome']);
    }

    public function test_child_inherits_parent_requirement(): void
    {
        $this->useAdapter(available: true, valid: false);
        $parent = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($parent, EventMeta::IS_PARENT, '1');
        update_post_meta($parent, EventMeta::REQUIRE_TURNSTILE, '1');
        $child = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($child, EventMeta::PARENT_EVENT, (string) $parent);
        update_post_meta($child, EventMeta::REGISTRATION_OPEN, '1');
        // Child itself has no require meta — it must inherit the parent's.
        $res = $this->register($child, ['parent_id' => $parent, 'turnstile_token' => 'bad']);
        self::assertSame(422, $res->get_status());
        self::assertSame('turnstile_failed', $res->get_data()['error']);
    }
}
