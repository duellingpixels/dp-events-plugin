<?php
declare(strict_types=1);
namespace DpEvents\Tests\Integration\Blocks;

use DpEvents\Database\Schema;
use DpEvents\PostType\EventMeta;
use WP_UnitTestCase;

/** Available Turnstile stand-in for render tests (isAvailable + renderWidget). */
final class FakeRenderTurnstile
{
    public function isAvailable(): bool
    {
        return true;
    }
    public function renderWidget(): string
    {
        return '<div class="cf-turnstile" data-sitekey="SITE_KEY"></div>';
    }
}

final class TurnstileWidgetTest extends WP_UnitTestCase
{
    public function setUp(): void
    {
        parent::setUp();
        Schema::install();
    }

    public function tearDown(): void
    {
        remove_all_filters('dp_events_turnstile_adapter');
        parent::tearDown();
    }

    private function withAdapter(): void
    {
        add_filter('dp_events_turnstile_adapter', static fn () => new FakeRenderTurnstile());
    }

    private function renderRegistration(int $eventId): string
    {
        return render_block([
            'blockName' => 'dp-events/registration',
            'attrs' => ['eventId' => $eventId],
            'innerBlocks' => [], 'innerHTML' => '', 'innerContent' => [],
        ]);
    }

    public function test_widget_renders_when_event_requires_turnstile_and_available(): void
    {
        $this->withAdapter();
        $event = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($event, EventMeta::REGISTRATION_OPEN, '1');
        update_post_meta($event, EventMeta::REQUIRE_TURNSTILE, '1');

        self::assertStringContainsString('cf-turnstile', $this->renderRegistration($event));
    }

    public function test_widget_absent_when_event_does_not_require_turnstile(): void
    {
        $this->withAdapter(); // available, but the event doesn't require it
        $event = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($event, EventMeta::REGISTRATION_OPEN, '1');

        self::assertStringNotContainsString('cf-turnstile', $this->renderRegistration($event));
    }

    public function test_multivenue_child_renders_widget_via_inherited_parent_requirement(): void
    {
        $this->withAdapter();
        $parent = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($parent, EventMeta::IS_PARENT, '1');
        update_post_meta($parent, EventMeta::REQUIRE_TURNSTILE, '1'); // ticked once on the parent
        $child = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish', 'post_title' => 'Melbourne']);
        update_post_meta($child, EventMeta::PARENT_EVENT, (string) $parent);
        update_post_meta($child, EventMeta::REGISTRATION_OPEN, '1');

        $html = render_block([
            'blockName' => 'dp-events/multivenue-registration',
            'attrs' => ['parentId' => $parent],
            'innerBlocks' => [], 'innerHTML' => '', 'innerContent' => [],
        ]);
        self::assertStringContainsString('cf-turnstile', $html);
    }
}
