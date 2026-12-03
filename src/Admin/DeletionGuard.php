<?php
declare(strict_types=1);

namespace DpEvents\Admin;

use DpEvents\Database\Tables;
use DpEvents\PostType\EventMeta;
use DpEvents\PostType\EventPostType;
use DpEvents\PostType\MultiVenueRepository;

defined('ABSPATH') || exit;

final class DeletionGuard
{
    public static function boot(): void
    {
        add_action('before_delete_post', [self::class, 'onDelete'], 10, 1);
        add_action('wp_trash_post', [self::class, 'onDelete'], 10, 1);
    }

    public static function hasActiveRegistrations(int $eventId): bool
    {
        global $wpdb;
        $table = Tables::registrations($wpdb->prefix);
        return (bool) $wpdb->get_var($wpdb->prepare(
            "SELECT 1 FROM {$table} WHERE event_id = %d AND status IN ('confirmed','waitlisted') LIMIT 1",
            $eventId
        ));
    }

    public static function blocksDeletion(int $eventId): bool
    {
        if (get_post_type($eventId) !== EventPostType::SLUG) {
            return false;
        }
        if (self::hasActiveRegistrations($eventId)) {
            return true;
        }
        if (EventMeta::isParent($eventId)) {
            foreach ((new MultiVenueRepository())->allChildren($eventId) as $child) {
                if (self::hasActiveRegistrations($child->ID)) {
                    return true;
                }
            }
        }
        return false;
    }

    public static function onDelete(int $postId): void
    {
        if (!self::blocksDeletion($postId)) {
            // Parent with no active registrations: detach children to standalone.
            if (EventMeta::isParent($postId)) {
                foreach ((new MultiVenueRepository())->allChildren($postId) as $child) {
                    delete_post_meta($child->ID, EventMeta::PARENT_EVENT);
                }
            }
            return;
        }
        wp_die(
            esc_html__('This event has active registrations (or child locations that do) and cannot be deleted. Cancel or export them first.', 'dp-events'),
            esc_html__('Deletion blocked', 'dp-events'),
            ['back_link' => true]
        );
    }
}
