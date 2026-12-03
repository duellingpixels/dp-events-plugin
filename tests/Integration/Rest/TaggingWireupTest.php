<?php
declare(strict_types=1);
namespace DpEvents\Tests\Integration\Rest;

use DpEvents\Database\Schema;
use DpEvents\PostType\EventMeta;
use DpEvents\Registration\CapacityRepository;
use DpEvents\Registration\Registrar;
use DpEvents\Registration\RegistrationRepository;
use DpEvents\Registration\Status;
use WP_REST_Request;
use WP_UnitTestCase;

final class RecordingSubscriber
{
    public array $tagged = [];   // [email => tag]
    public array $optedIn = [];  // email list
    public array $untagged = []; // [email => tag]
    public function tagLocation($e, $f, $l, $tag): bool { $this->tagged[$e] = $tag; return true; }
    public function markOptedIn($e, $f, $l): bool { $this->optedIn[] = $e; return true; }
    public function untagLocation($e, $tag): bool { $this->untagged[$e] = $tag; return true; }
    public function ensureRecordId($e, $f, $l): ?int { return 1; }
    public function subscribe($e, $f, $l): bool { return true; }
}

final class TaggingWireupTest extends WP_UnitTestCase
{
    private RecordingSubscriber $rec;

    public function setUp(): void
    {
        parent::setUp();
        Schema::install();
        do_action('rest_api_init');
        $this->rec = new RecordingSubscriber();
        add_filter('dp_events_subscriber_adapter', fn () => $this->rec);
    }

    public function tearDown(): void
    {
        remove_all_filters('dp_events_subscriber_adapter');
        parent::tearDown();
    }

    private function child(string $tag = 'summit-mel'): int
    {
        $id = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($id, EventMeta::REGISTRATION_OPEN, '1');
        update_post_meta($id, EventMeta::LOCATION_TAG, $tag);
        return $id;
    }

    private function register(int $event, string $email, bool $subscribe): \WP_REST_Response
    {
        $req = new WP_REST_Request('POST', '/dp-events/v1/register');
        $req->set_header('X-WP-Nonce', wp_create_nonce('wp_rest'));
        foreach (['event_id' => $event, 'first_name' => 'A', 'email' => $email,
            'subscribe' => $subscribe ? '1' : ''] as $k => $v) {
            $req->set_param($k, $v);
        }
        return rest_get_server()->dispatch($req);
    }

    public function test_no_tick_means_no_tag_and_no_subscriber(): void
    {
        $event = $this->child('summit-mel');
        $this->register($event, 'a@example.net', false);
        self::assertArrayNotHasKey('a@example.net', $this->rec->tagged);
        self::assertNotContains('a@example.net', $this->rec->optedIn);
    }

    public function test_tick_adds_subscriber_and_tag(): void
    {
        $event = $this->child('summit-syd');
        $this->register($event, 'b@example.net', true);
        self::assertSame('summit-syd', $this->rec->tagged['b@example.net'] ?? null);
        self::assertContains('b@example.net', $this->rec->optedIn);
    }

    public function test_waitlisted_registrant_without_tick_is_never_tagged_even_after_promotion(): void
    {
        $event = $this->child('summit-bne');
        update_post_meta($event, EventMeta::ALLOW_WAITLIST, '1');
        (new CapacityRepository())->setCapacity($event, 1);

        $this->register($event, 'first@example.net', false);
        $this->register($event, 'waiting@example.net', false);

        $repo = new RegistrationRepository();
        $waiting = $repo->findActiveByEmail($event, 'waiting@example.net');
        self::assertSame(Status::Waitlisted, $waiting->status);
        self::assertFalse($waiting->subscribedNewsletter);

        // Cancelling the confirmed person moves the waitlisted person up.
        $first = $repo->findActiveByEmail($event, 'first@example.net');
        (new Registrar(new CapacityRepository(), $repo))->cancelById($first->id);

        self::assertSame(Status::Confirmed, $repo->findActiveByEmail($event, 'waiting@example.net')->status);
        self::assertSame([], $this->rec->tagged);
        self::assertSame([], $this->rec->optedIn);
    }
}
