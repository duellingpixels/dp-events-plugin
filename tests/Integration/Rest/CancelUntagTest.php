<?php
declare(strict_types=1);
namespace DpEvents\Tests\Integration\Rest;

use DpEvents\Database\Schema;
use DpEvents\PostType\EventMeta;
use DpEvents\Registration\CapacityRepository;
use DpEvents\Registration\Registrar;
use DpEvents\Registration\RegistrationRepository;
use DpEvents\Rest\RegisterController;
use WP_UnitTestCase;

final class CancelRecordingSubscriber
{
    public array $untagged = [];
    public function tagLocation($e, $f, $l, $tag): bool { return true; }
    public function markOptedIn($e, $f, $l): bool { return true; }
    public function untagLocation($e, $tag): bool { $this->untagged[$e] = $tag; return true; }
    public function ensureRecordId($e, $f, $l): ?int { return 1; }
    public function subscribe($e, $f, $l): bool { return true; }
}

final class CancelUntagTest extends WP_UnitTestCase
{
    private CancelRecordingSubscriber $rec;

    public function setUp(): void
    {
        parent::setUp();
        Schema::install();
        $this->rec = new CancelRecordingSubscriber();
        add_filter('dp_events_subscriber_adapter', fn () => $this->rec);
    }

    public function tearDown(): void
    {
        remove_all_filters('dp_events_subscriber_adapter');
        unset($_GET['dp_events_cancel'], $_GET['token'], $_POST['dp_events_cancel_confirm']);
        $_SERVER['REQUEST_METHOD'] = 'GET';
        parent::tearDown();
    }

    private function makeChild(string $tag): int
    {
        $id = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($id, EventMeta::REGISTRATION_OPEN, '1');
        if ($tag !== '') {
            update_post_meta($id, EventMeta::LOCATION_TAG, $tag);
        }
        return $id;
    }

    private function registerActive(int $event, string $email): string
    {
        (new Registrar(new CapacityRepository(), new RegistrationRepository()))->register($event, [
            'first_name' => 'A', 'last_name' => 'B', 'email' => $email,
            'user_id' => 0, 'subscribe' => false, 'answers' => [],
        ]);
        return (new RegistrationRepository())->findActiveByEmail($event, $email)->token;
    }

    /** Follow the cancel link and press the confirm button (the POST that actually cancels). */
    private function cancel(string $token): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['dp_events_cancel_confirm'] = '1';
        $this->openCancelLink($token);
    }

    /** Run the cancel handler with whatever request method is set; returns the wp_die message. */
    private function openCancelLink(string $token): string
    {
        $_GET['dp_events_cancel'] = '1';
        $_GET['token'] = $token;
        try {
            (new RegisterController())->maybeHandleCancel();
        } catch (\WPDieException $e) {
            // expected: wp_die throws in the WP test suite instead of exiting
            return $e->getMessage();
        }
        return '';
    }

    public function test_opening_the_link_shows_a_confirm_page_and_does_not_cancel(): void
    {
        $event = $this->makeChild('summit-syd');
        $token = $this->registerActive($event, 'g@example.net');

        $_SERVER['REQUEST_METHOD'] = 'GET';
        $page = $this->openCancelLink($token);

        self::assertStringContainsString('<form method="post"', $page);
        self::assertStringContainsString('dp_events_cancel_confirm', $page);
        self::assertNotNull((new RegistrationRepository())->findActiveByEmail($event, 'g@example.net'));
        self::assertSame([], $this->rec->untagged);
    }

    public function test_a_post_without_the_confirm_field_does_not_cancel(): void
    {
        $event = $this->makeChild('');
        $token = $this->registerActive($event, 'h@example.net');

        $_SERVER['REQUEST_METHOD'] = 'POST';
        $this->openCancelLink($token);

        self::assertNotNull((new RegistrationRepository())->findActiveByEmail($event, 'h@example.net'));
    }

    public function test_confirm_post_cancels(): void
    {
        $event = $this->makeChild('');
        $token = $this->registerActive($event, 'i@example.net');

        $this->cancel($token);

        self::assertNull((new RegistrationRepository())->findActiveByEmail($event, 'i@example.net'));
    }

    public function test_no_tag_does_not_untag(): void
    {
        $event = $this->makeChild('');
        $this->cancel($this->registerActive($event, 'a@example.net'));
        self::assertSame([], $this->rec->untagged);
    }

    public function test_untags_when_no_other_active_with_tag(): void
    {
        $event = $this->makeChild('summit-syd');
        $this->cancel($this->registerActive($event, 'b@example.net'));
        self::assertSame('summit-syd', $this->rec->untagged['b@example.net'] ?? null);
    }

    public function test_does_not_untag_when_other_active_shares_tag(): void
    {
        $eventA = $this->makeChild('summit-syd');
        $eventB = $this->makeChild('summit-syd');
        $tokenA = $this->registerActive($eventA, 'c@example.net');
        $this->registerActive($eventB, 'c@example.net'); // still active in B with same tag
        $this->cancel($tokenA);
        self::assertArrayNotHasKey('c@example.net', $this->rec->untagged);
    }
}
