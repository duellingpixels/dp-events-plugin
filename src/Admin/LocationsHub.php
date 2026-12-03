<?php
declare(strict_types=1);

namespace DpEvents\Admin;

use DpEvents\PostType\EventMeta;
use DpEvents\PostType\EventPostType;
use DpEvents\PostType\MultiVenueRepository;

defined('ABSPATH') || exit;

final class LocationsHub
{
    public static function boot(): void
    {
        add_action('wp_ajax_dp_events_add_location', [self::class, 'ajaxAddLocation']);
    }

    /** Create a draft child event linked to $parentId with the next order. */
    public static function createChild(int $parentId, string $title): int
    {
        $existing = (new MultiVenueRepository())->allChildren($parentId);
        $nextOrder = count($existing) + 1;
        $childId = wp_insert_post([
            'post_type' => EventPostType::SLUG,
            'post_status' => 'draft',
            'post_title' => $title !== '' ? $title : __('New location', 'dp-events'),
        ], true);
        if (is_wp_error($childId)) {
            return 0;
        }
        update_post_meta($childId, EventMeta::PARENT_EVENT, (string) $parentId);
        update_post_meta($childId, EventMeta::LOCATION_ORDER, (string) $nextOrder);
        update_post_meta($childId, EventMeta::REGISTRATION_OPEN, '1');
        return (int) $childId;
    }

    public static function ajaxAddLocation(): void
    {
        check_ajax_referer('dp_events_hub', 'nonce');
        $parentId = (int) ($_POST['parent_id'] ?? 0);
        if (!current_user_can('edit_dp_event', $parentId)) {
            wp_send_json_error(['message' => 'forbidden'], 403);
        }
        $title = sanitize_text_field(wp_unslash((string) ($_POST['title'] ?? '')));
        $childId = self::createChild($parentId, $title);
        if ($childId === 0) {
            wp_send_json_error(['message' => 'create_failed'], 500);
        }
        wp_send_json_success(['id' => $childId, 'edit_url' => get_edit_post_link($childId, 'raw')]);
    }
}
