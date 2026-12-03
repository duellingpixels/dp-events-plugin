<?php

declare(strict_types=1);

namespace DpEvents\Blocks;

use DpEvents\PostType\EventMeta;
use DpEvents\PostType\EventPostType;

defined('ABSPATH') || exit;

final class EventsListRepository
{
    private \DpEvents\PostType\SessionRepository $sessions;

    public function __construct(?\DpEvents\PostType\SessionRepository $sessions = null)
    {
        $this->sessions = $sessions ?? new \DpEvents\PostType\SessionRepository();
    }

    /** @return list<int> Published parents + standalones; multi-venue children excluded. */
    public function candidateIds(): array
    {
        $ids = get_posts([
            'post_type'      => EventPostType::SLUG,
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'orderby'        => 'ID',
            'order'          => 'ASC',
            'meta_query'     => [
                'relation' => 'OR',
                [
                    'key'     => EventMeta::PARENT_EVENT,
                    'compare' => 'NOT EXISTS',
                ],
                [
                    'key'     => EventMeta::PARENT_EVENT,
                    'value'   => 0,
                    'compare' => '<=',
                    'type'    => 'NUMERIC',
                ],
            ],
        ]);

        return array_map('intval', $ids);
    }

    /**
     * @return array{title:string,url:string,image_html:string,location_label:string,status:string,bucket:string,sort_ts:int,date_label:string}|null
     */
    public function resolveEvent(int $eventId, int $now): ?array
    {
        $sessions = $this->displaySessions($eventId);
        if ($sessions === []) {
            return null;
        }

        $starts = [];
        $ends = [];
        foreach ($sessions as $session) {
            $starts[] = (int) strtotime($session->startsAtUtc . ' UTC');
            $ends[] = (int) strtotime($session->endsAtUtc . ' UTC');
        }

        $eventEnd = max($ends);
        $isUpcoming = $eventEnd >= $now;

        if ($isUpcoming) {
            $future = array_filter($starts, static fn (int $t): bool => $t >= $now);
            $sortTs = $future !== [] ? min($future) : min($starts);
        } else {
            $sortTs = max($starts);
        }

        $tz = new \DateTimeZone(EventMeta::timezone($eventId));
        $dateLabel = (string) wp_date((string) get_option('date_format', 'j F Y'), $sortTs, $tz);

        $location = EventMeta::isParent($eventId)
            ? __('Multiple locations', 'dp-events')
            : EventMeta::locationAddress($eventId);

        // Prefer an admin-set promotional/landing page over the event permalink.
        $landing = EventMeta::landingUrl($eventId);
        $url = $landing !== '' ? $landing : (string) get_permalink($eventId);

        return [
            'title'          => (string) get_the_title($eventId),
            'url'            => $url,
            'image_html'     => has_post_thumbnail($eventId)
                ? (string) get_the_post_thumbnail($eventId, 'medium_large', ['loading' => 'lazy'])
                : '',
            'location_label' => (string) $location,
            'status'         => '',
            'bucket'         => $isUpcoming ? 'upcoming' : 'past',
            'sort_ts'        => (int) $sortTs,
            'date_label'     => $dateLabel,
        ];
    }

    /**
     * Sessions used to date an event card. An event's own effective sessions,
     * or — for a multi-venue parent that holds none itself — the union of its
     * published children's sessions (real data stores the schedule per location
     * on the children, not on the parent container).
     *
     * @return list<\DpEvents\PostType\Session>
     */
    private function displaySessions(int $eventId): array
    {
        $sessions = $this->sessions->effectiveForEvent($eventId);
        if ($sessions !== [] || !EventMeta::isParent($eventId)) {
            return $sessions;
        }

        $aggregated = [];
        foreach ((new \DpEvents\PostType\MultiVenueRepository())->publishedChildren($eventId) as $child) {
            foreach ($this->sessions->forEvent((int) $child->ID) as $session) {
                $aggregated[] = $session;
            }
        }

        return $aggregated;
    }

    /**
     * @param array<string,mixed> $atts
     * @return list<array{title:string,url:string,image_html:string,location_label:string,status:string,bucket:string,sort_ts:int,date_label:string}>
     */
    private function externalItems(string $scope, array $atts, int $now): array
    {
        // Trust boundary: 'image_html' returned by callbacks is echoed UNescaped in
        // render.php, so callbacks MUST return already-safe HTML here (e.g. the
        // output of get_the_post_thumbnail()) — never raw/untrusted user input.
        /** @var mixed $raw */
        $raw = apply_filters('dp_events_list_additional_items', [], $scope, $atts);
        if (!is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $item) {
            if (!is_array($item) || !isset($item['start_ts'], $item['title'], $item['url'])) {
                continue;
            }
            $start = (int) $item['start_ts'];
            $end = (int) ($item['end_ts'] ?? $start);
            $isUpcoming = $end >= $now;

            $out[] = [
                'title'          => (string) $item['title'],
                'url'            => (string) $item['url'],
                'image_html'     => (string) ($item['image_html'] ?? ''),
                'location_label' => (string) ($item['location_label'] ?? ''),
                'status'         => (string) ($item['status'] ?? ''),
                'bucket'         => $isUpcoming ? 'upcoming' : 'past',
                'sort_ts'        => $start,
                'date_label'     => (string) wp_date((string) get_option('date_format', 'j F Y'), $start),
            ];
        }

        return $out;
    }

    /**
     * @param array<string,mixed> $atts
     * @return list<array{title:string,url:string,image_html:string,location_label:string,status:string,bucket:string,sort_ts:int,date_label:string}>
     */
    public function items(string $scope, array $atts, int $now, int $count): array
    {
        $items = [];
        foreach ($this->candidateIds() as $id) {
            $resolved = $this->resolveEvent($id, $now);
            if ($resolved !== null) {
                $items[] = $resolved;
            }
        }
        foreach ($this->externalItems($scope, $atts, $now) as $external) {
            $items[] = $external;
        }

        if ($scope === 'upcoming' || $scope === 'past') {
            $items = array_values(array_filter($items, static fn (array $i): bool => $i['bucket'] === $scope));
        }

        usort($items, static function (array $a, array $b): int {
            if ($a['bucket'] !== $b['bucket']) {
                return $a['bucket'] === 'upcoming' ? -1 : 1; // upcoming first for scope=all
            }
            return $a['bucket'] === 'upcoming'
                ? $a['sort_ts'] <=> $b['sort_ts']   // upcoming ascending
                : $b['sort_ts'] <=> $a['sort_ts'];  // past descending
        });

        return array_slice($items, 0, max(1, $count));
    }
}
