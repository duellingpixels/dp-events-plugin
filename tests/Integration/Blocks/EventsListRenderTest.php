<?php
declare(strict_types=1);

namespace DpEvents\Tests\Integration\Blocks;

use DpEvents\PostType\EventMeta;
use DpEvents\PostType\SessionRepository;
use WP_UnitTestCase;

final class EventsListRenderTest extends WP_UnitTestCase
{
    private function render(array $attrs): string
    {
        $block = [
            'blockName'    => 'dp-events/events-list',
            'attrs'        => $attrs,
            'innerBlocks'  => [],
            'innerHTML'    => '',
            'innerContent' => [],
        ];
        return render_block($block);
    }

    private function seedSession(int $eventId, string $startUtc, string $endUtc): void
    {
        (new SessionRepository())->replaceForEvent($eventId, [
            ['starts_at' => $startUtc, 'ends_at' => $endUtc, 'location' => ''],
        ]);
    }

    public function test_parent_renders_once_and_children_excluded(): void
    {
        $parent = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish', 'post_title' => 'National Summit']);
        update_post_meta($parent, EventMeta::IS_PARENT, '1');
        $this->seedSession($parent, '2030-05-28 09:00:00', '2030-05-28 12:00:00');

        $child = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish', 'post_title' => 'National Summit Melbourne']);
        update_post_meta($child, EventMeta::PARENT_EVENT, (string) $parent);

        $html = $this->render(['scope' => 'upcoming', 'count' => 10, 'columns' => 3]);

        self::assertStringContainsString('National Summit', $html);
        self::assertStringNotContainsString('National Summit Melbourne', $html); // child excluded
        self::assertStringContainsString('Multiple locations', $html);
        self::assertStringContainsString('dp-events-list--cols-3', $html);
    }

    public function test_card_links_to_landing_url_when_set(): void
    {
        $event = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish', 'post_title' => 'Promo Event']);
        $this->seedSession($event, '2030-05-28 09:00:00', '2030-05-28 12:00:00');
        update_post_meta($event, EventMeta::LANDING_URL, 'https://promo.example/landing');

        $html = $this->render(['scope' => 'upcoming', 'count' => 10]);

        self::assertStringContainsString('href="https://promo.example/landing"', $html);
        self::assertStringNotContainsString(get_permalink($event), $html); // permalink not used as the link
    }

    public function test_empty_state_when_no_matching_events(): void
    {
        $html = $this->render(['scope' => 'upcoming', 'count' => 3]);
        self::assertStringContainsString('dp-events-list__empty', $html);
        self::assertStringContainsString('No events found.', $html);
    }

    public function test_standalone_shows_its_own_venue(): void
    {
        $event = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish', 'post_title' => 'Local Meetup']);
        update_post_meta($event, EventMeta::LOCATION_DEFAULT, 'Example Hall');
        $this->seedSession($event, '2030-03-01 09:00:00', '2030-03-01 12:00:00');

        $html = $this->render(['scope' => 'upcoming', 'count' => 10]);

        self::assertStringContainsString('Example Hall', $html);
        self::assertStringNotContainsString('Multiple locations', $html);
    }

    public function test_status_badge_renders_for_external_item_with_status(): void
    {
        $external = static function (array $items): array {
            $items[] = [
                'title'    => 'Cancelled Summit',
                'url'      => 'https://example.test/events/cancelled/',
                'start_ts' => strtotime('2030-01-01 09:00:00 UTC'),
                'status'   => 'Cancelled',
            ];
            return $items;
        };
        add_filter('dp_events_list_additional_items', $external);

        try {
            $html = $this->render(['scope' => 'upcoming', 'count' => 10]);
        } finally {
            remove_filter('dp_events_list_additional_items', $external);
        }

        self::assertStringContainsString('dp-events-card__status--cancelled', $html);
        self::assertStringContainsString('Cancelled', $html);
    }
}
