<?php
declare(strict_types=1);

namespace DpEvents\PostType;

use WP_Post;

defined('ABSPATH') || exit;

final class MultiVenueRepository
{
    /** @return list<WP_Post> published children ordered by _dp_location_order then ID */
    public function publishedChildren(int $parentId): array
    {
        return $this->children($parentId, ['publish']);
    }

    /** @return list<WP_Post> all children (any status) */
    public function allChildren(int $parentId): array
    {
        return $this->children($parentId, ['publish', 'draft', 'pending', 'private']);
    }

    /**
     * @param list<string> $statuses
     * @return list<WP_Post>
     */
    private function children(int $parentId, array $statuses): array
    {
        $posts = get_posts([
            'post_type' => EventPostType::SLUG,
            'post_status' => $statuses,
            'numberposts' => -1,
            'meta_key' => EventMeta::PARENT_EVENT,
            'meta_value' => (string) $parentId,
            'orderby' => ['menu_order' => 'ASC', 'ID' => 'ASC'],
        ]);
        usort($posts, static function (WP_Post $a, WP_Post $b): int {
            $oa = EventMeta::locationOrder($a->ID);
            $ob = EventMeta::locationOrder($b->ID);
            return $oa <=> $ob ?: $a->ID <=> $b->ID;
        });
        return array_values($posts);
    }

    public function isParent(int $eventId): bool
    {
        return EventMeta::isParent($eventId);
    }

    public function childBelongsToParent(int $childId, int $parentId): bool
    {
        return EventMeta::parentEvent($childId) === $parentId && $parentId > 0;
    }

    /** @return list<int> child event IDs whose _dp_location_tag equals $tag */
    public function eventIdsWithTag(string $tag): array
    {
        if ($tag === '') {
            return [];
        }
        $ids = get_posts([
            'post_type' => EventPostType::SLUG,
            'post_status' => 'any',
            'numberposts' => -1,
            'fields' => 'ids',
            'meta_key' => EventMeta::LOCATION_TAG,
            'meta_value' => $tag,
        ]);
        return array_map('intval', $ids);
    }
}
