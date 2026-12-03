<?php
declare(strict_types=1);

namespace DpEvents\Tests\Integration\Blocks;

use DpEvents\Blocks\EventsListRepository;
use DpEvents\PostType\EventMeta;
use WP_UnitTestCase;

final class EventsListRepositoryTest extends WP_UnitTestCase
{
    public function test_candidate_ids_include_parents_and_standalones_and_exclude_children(): void
    {
        $parent = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($parent, EventMeta::IS_PARENT, '1');

        $child = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($child, EventMeta::PARENT_EVENT, (string) $parent);

        $standalone = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);

        $draft = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'draft']);

        $ids = (new EventsListRepository())->candidateIds();

        self::assertContains($parent, $ids);
        self::assertContains($standalone, $ids);
        self::assertNotContains($child, $ids);   // multi-venue child excluded
        self::assertNotContains($draft, $ids);    // unpublished excluded
    }

    public function test_candidate_ids_include_multivenue_parent_with_zero_parent_meta(): void
    {
        $parent = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($parent, EventMeta::IS_PARENT, '1');
        update_post_meta($parent, EventMeta::PARENT_EVENT, '0');

        $child = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($child, EventMeta::PARENT_EVENT, (string) $parent);

        $ids = (new EventsListRepository())->candidateIds();

        self::assertContains($parent, $ids);      // parent has _dp_parent_event='0', not a real parent id
        self::assertNotContains($child, $ids);     // positive parent id => genuine multi-venue child
    }

    private function seedSession(int $eventId, string $startUtc, string $endUtc): void
    {
        (new \DpEvents\PostType\SessionRepository())->replaceForEvent($eventId, [
            ['starts_at' => $startUtc, 'ends_at' => $endUtc, 'location' => ''],
        ]);
    }

    public function test_resolve_event_buckets_future_event_as_upcoming(): void
    {
        $now = strtotime('2026-07-14 00:00:00 UTC');
        $event = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish', 'post_title' => 'Future Summit']);
        $this->seedSession($event, '2030-01-10 09:00:00', '2030-01-10 12:00:00');

        $item = (new EventsListRepository())->resolveEvent($event, $now);

        self::assertNotNull($item);
        self::assertSame('upcoming', $item['bucket']);
        self::assertSame('Future Summit', $item['title']);
        self::assertSame(strtotime('2030-01-10 09:00:00 UTC'), $item['sort_ts']);
    }

    public function test_resolve_event_buckets_past_event_as_past(): void
    {
        $now = strtotime('2026-07-14 00:00:00 UTC');
        $event = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        $this->seedSession($event, '2020-01-10 09:00:00', '2020-01-10 12:00:00');

        $item = (new EventsListRepository())->resolveEvent($event, $now);

        self::assertNotNull($item);
        self::assertSame('past', $item['bucket']);
    }

    public function test_resolve_event_parent_shows_multiple_locations(): void
    {
        $now = strtotime('2026-07-14 00:00:00 UTC');
        $parent = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($parent, EventMeta::IS_PARENT, '1');
        $this->seedSession($parent, '2030-01-10 09:00:00', '2030-01-10 12:00:00');

        $item = (new EventsListRepository())->resolveEvent($parent, $now);

        self::assertSame('Multiple locations', $item['location_label']);
    }

    public function test_resolve_parent_without_own_sessions_uses_children_sessions(): void
    {
        $now = strtotime('2026-07-14 00:00:00 UTC');
        $parent = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish', 'post_title' => 'Example Parent Event']);
        update_post_meta($parent, EventMeta::IS_PARENT, '1');
        // Parent has NO sessions of its own; the sessions live on the children.

        $melbourne = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($melbourne, EventMeta::PARENT_EVENT, (string) $parent);
        update_post_meta($melbourne, EventMeta::LOCATION_ORDER, '1');
        $this->seedSession($melbourne, '2030-09-16 09:00:00', '2030-09-16 12:00:00');

        $sydney = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($sydney, EventMeta::PARENT_EVENT, (string) $parent);
        update_post_meta($sydney, EventMeta::LOCATION_ORDER, '2');
        $this->seedSession($sydney, '2030-09-18 09:00:00', '2030-09-18 12:00:00');

        $item = (new EventsListRepository())->resolveEvent($parent, $now);

        self::assertNotNull($item);
        self::assertSame('upcoming', $item['bucket']);
        self::assertSame('Multiple locations', $item['location_label']);
        self::assertSame(strtotime('2030-09-16 09:00:00 UTC'), $item['sort_ts']); // earliest child session
    }

    public function test_resolve_event_uses_landing_url_when_set(): void
    {
        $now = strtotime('2026-07-14 00:00:00 UTC');
        $event = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        $this->seedSession($event, '2030-01-10 09:00:00', '2030-01-10 12:00:00');
        update_post_meta($event, EventMeta::LANDING_URL, 'https://promo.example/x');

        $item = (new EventsListRepository())->resolveEvent($event, $now);

        self::assertSame('https://promo.example/x', $item['url']);
    }

    public function test_resolve_event_falls_back_to_permalink_without_landing_url(): void
    {
        $now = strtotime('2026-07-14 00:00:00 UTC');
        $event = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        $this->seedSession($event, '2030-01-10 09:00:00', '2030-01-10 12:00:00');

        $item = (new EventsListRepository())->resolveEvent($event, $now);

        self::assertSame(get_permalink($event), $item['url']);
    }

    public function test_resolve_event_without_sessions_returns_null(): void
    {
        $now = strtotime('2026-07-14 00:00:00 UTC');
        $event = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);

        self::assertNull((new EventsListRepository())->resolveEvent($event, $now));
    }

    public function test_items_merges_external_filter_items_and_sorts_upcoming_ascending(): void
    {
        $now = strtotime('2026-07-14 00:00:00 UTC');

        $dpEvent = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish', 'post_title' => 'DP Later']);
        $this->seedSession($dpEvent, '2030-06-01 09:00:00', '2030-06-01 12:00:00');

        $external = static function (array $items) use ($now): array {
            $items[] = [
                'title'          => 'Legacy Sooner',
                'url'            => 'https://example.test/events/legacy/',
                'start_ts'       => strtotime('2030-01-01 09:00:00 UTC'),
                'location_label' => 'Melbourne',
            ];
            return $items;
        };
        add_filter('dp_events_list_additional_items', $external);

        try {
            $items = (new EventsListRepository())->items('upcoming', [], $now, 10);
        } finally {
            remove_filter('dp_events_list_additional_items', $external);
        }

        self::assertCount(2, $items);
        self::assertSame('Legacy Sooner', $items[0]['title']); // Jan 2030 before Jun 2030
        self::assertSame('DP Later', $items[1]['title']);
        self::assertSame('Melbourne', $items[0]['location_label']);
    }

    public function test_items_filters_by_scope_and_respects_count(): void
    {
        $now = strtotime('2026-07-14 00:00:00 UTC');

        $future1 = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        $this->seedSession($future1, '2030-01-01 09:00:00', '2030-01-01 12:00:00');
        $future2 = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        $this->seedSession($future2, '2030-02-01 09:00:00', '2030-02-01 12:00:00');
        $past = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        $this->seedSession($past, '2020-01-01 09:00:00', '2020-01-01 12:00:00');

        $repo = new EventsListRepository();

        $upcoming = $repo->items('upcoming', [], $now, 10);
        self::assertCount(2, $upcoming);
        foreach ($upcoming as $item) {
            self::assertSame('upcoming', $item['bucket']);
        }

        $pastItems = $repo->items('past', [], $now, 10);
        self::assertCount(1, $pastItems);
        self::assertSame('past', $pastItems[0]['bucket']);

        $limited = $repo->items('upcoming', [], $now, 1);
        self::assertCount(1, $limited);
    }

    public function test_resolve_event_multi_session_spanning_now_is_upcoming_and_sorts_by_next_future_start(): void
    {
        $now = strtotime('2026-07-14 00:00:00 UTC');
        $event = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        (new \DpEvents\PostType\SessionRepository())->replaceForEvent($event, [
            ['starts_at' => '2020-01-10 09:00:00', 'ends_at' => '2020-01-10 12:00:00', 'location' => ''],
            ['starts_at' => '2030-06-01 09:00:00', 'ends_at' => '2030-06-01 12:00:00', 'location' => ''],
        ]);

        $item = (new EventsListRepository())->resolveEvent($event, $now);

        self::assertNotNull($item);
        self::assertSame('upcoming', $item['bucket']);
        self::assertSame(strtotime('2030-06-01 09:00:00 UTC'), $item['sort_ts']); // next future start, not earliest start
    }

    public function test_resolve_event_past_only_multi_session_sorts_by_latest_start(): void
    {
        $now = strtotime('2026-07-14 00:00:00 UTC');
        $event = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        (new \DpEvents\PostType\SessionRepository())->replaceForEvent($event, [
            ['starts_at' => '2019-01-10 09:00:00', 'ends_at' => '2019-01-10 12:00:00', 'location' => ''],
            ['starts_at' => '2020-03-15 09:00:00', 'ends_at' => '2020-03-15 12:00:00', 'location' => ''],
        ]);

        $item = (new EventsListRepository())->resolveEvent($event, $now);

        self::assertNotNull($item);
        self::assertSame('past', $item['bucket']);
        self::assertSame(strtotime('2020-03-15 09:00:00 UTC'), $item['sort_ts']); // latest start, not earliest
    }

    public function test_items_external_item_with_future_end_ts_buckets_upcoming(): void
    {
        $now = strtotime('2026-07-14 00:00:00 UTC');

        $external = static function (array $items): array {
            $items[] = [
                'title'    => 'Long Running Legacy Event',
                'url'      => 'https://example.test/events/long-running/',
                'start_ts' => strtotime('2026-07-10 09:00:00 UTC'), // past relative to $now
                'end_ts'   => strtotime('2030-01-01 09:00:00 UTC'), // future relative to $now
            ];
            return $items;
        };
        add_filter('dp_events_list_additional_items', $external);

        try {
            $upcoming = (new EventsListRepository())->items('upcoming', [], $now, 10);
            $past = (new EventsListRepository())->items('past', [], $now, 10);
        } finally {
            remove_filter('dp_events_list_additional_items', $external);
        }

        self::assertContains('Long Running Legacy Event', array_column($upcoming, 'title'));
        self::assertNotContains('Long Running Legacy Event', array_column($past, 'title'));
    }
}
