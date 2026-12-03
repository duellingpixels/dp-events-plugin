<?php
declare(strict_types=1);
namespace DpEvents\Tests\Integration\Blocks;

use DpEvents\PostType\EventMeta;
use DpEvents\PostType\SessionRepository;
use WP_UnitTestCase;

final class MultiVenueRefinementsTest extends WP_UnitTestCase
{
    /** @param array<string,mixed> $attrs */
    private function render(int $parent, array $attrs): string
    {
        $attrs['parentId'] = $parent;
        $block = ['blockName' => 'dp-events/multivenue-registration',
            'attrs' => $attrs, 'innerBlocks' => [], 'innerHTML' => '', 'innerContent' => []];
        return render_block($block);
    }

    private function parentWithChildren(): array
    {
        $parent = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($parent, EventMeta::IS_PARENT, '1');

        $syd = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish',
            'post_title' => 'Sydney', 'post_name' => 'sydney']);
        update_post_meta($syd, EventMeta::PARENT_EVENT, (string) $parent);
        update_post_meta($syd, EventMeta::REGISTRATION_OPEN, '1');
        update_post_meta($syd, EventMeta::LOCATION_ORDER, '1');
        update_post_meta($syd, EventMeta::LOCATION_TYPE, 'physical');
        update_post_meta($syd, EventMeta::LOCATION_DEFAULT, 'Darling Harbour, Sydney'); // address — should now be IGNORED on the card
        (new SessionRepository())->replaceForEvent($syd, [
            ['starts_at' => '2026-09-01 09:00:00', 'ends_at' => '2026-09-01 10:00:00', 'location' => 'Room A'],
            ['starts_at' => '2026-09-01 11:00:00', 'ends_at' => '2026-09-01 12:00:00', 'location' => 'Room B'],
            ['starts_at' => '2026-09-02 09:00:00', 'ends_at' => '2026-09-02 10:00:00', 'location' => 'Room A'], // duplicate → deduped
        ]);

        $online = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish',
            'post_title' => 'Online', 'post_name' => 'online']);
        update_post_meta($online, EventMeta::PARENT_EVENT, (string) $parent);
        update_post_meta($online, EventMeta::REGISTRATION_OPEN, '1');
        update_post_meta($online, EventMeta::LOCATION_ORDER, '2');
        update_post_meta($online, EventMeta::LOCATION_TYPE, 'online');

        $noaddr = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish',
            'post_title' => 'TBD', 'post_name' => 'tbd']);
        update_post_meta($noaddr, EventMeta::PARENT_EVENT, (string) $parent);
        update_post_meta($noaddr, EventMeta::REGISTRATION_OPEN, '1');
        update_post_meta($noaddr, EventMeta::LOCATION_ORDER, '3');
        update_post_meta($noaddr, EventMeta::LOCATION_TYPE, 'physical'); // no LOCATION_DEFAULT

        return [$parent, $syd, $online, $noaddr];
    }

    public function test_show_spots_attribute_emitted_on_root(): void
    {
        [$parent] = $this->parentWithChildren();
        self::assertStringContainsString('data-show-spots="0"', $this->render($parent, []));
        self::assertStringContainsString('data-show-spots="1"', $this->render($parent, ['showSpots' => true]));
    }

    public function test_cards_emit_location_slug(): void
    {
        [$parent] = $this->parentWithChildren();
        $html = $this->render($parent, []);
        self::assertStringContainsString('data-location-slug="sydney"', $html);
        self::assertStringContainsString('data-location-slug="online"', $html);
    }

    public function test_card_detail_shows_distinct_session_locations_or_virtual_when_enabled(): void
    {
        [$parent] = $this->parentWithChildren();
        $html = $this->render($parent, ['showLocationDetail' => true]);
        // Card now shows the distinct session locations (deduped, in order), NOT the venue address.
        self::assertStringContainsString('Room A, Room B', $html);
        self::assertStringNotContainsString('Darling Harbour, Sydney', $html);
        self::assertStringContainsString('Virtual', $html);
        self::assertStringNotContainsString('>physical<', $html);
        // Sydney (session locations) + Online (Virtual); the TBD physical child has no sessions → no detail span.
        self::assertSame(2, substr_count($html, 'dp-mv-card-detail'));
    }

    public function test_card_detail_hidden_when_disabled(): void
    {
        [$parent] = $this->parentWithChildren();
        $html = $this->render($parent, ['showLocationDetail' => false]);
        self::assertStringNotContainsString('dp-mv-card-detail', $html);
        self::assertStringNotContainsString('Virtual', $html);
    }
}
