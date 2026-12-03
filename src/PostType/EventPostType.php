<?php

declare(strict_types=1);

namespace DpEvents\PostType;

use DpEvents\Core\Capabilities;

defined('ABSPATH') || exit;

final class EventPostType
{
    public const SLUG = 'dp_event';

    public static function register(): void
    {
        register_post_type(self::SLUG, [
            'labels' => [
                'name' => __('Events', 'dp-events'),
                'singular_name' => __('Event', 'dp-events'),
                'add_new_item' => __('Add New Event', 'dp-events'),
                'edit_item' => __('Edit Event', 'dp-events'),
                'menu_name' => __('Events', 'dp-events'),
            ],
            'public' => true,
            'show_in_rest' => true,
            'menu_icon' => 'dashicons-calendar-alt',
            'supports' => ['title', 'thumbnail'],
            'has_archive' => false,
            'rewrite' => ['slug' => 'events'],
            'capability_type' => Capabilities::SINGULAR,
            'map_meta_cap' => true,
        ]);

        register_post_meta(self::SLUG, EventMeta::IS_PARENT, [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'auth_callback' => static fn (): bool => current_user_can('edit_dp_events'),
        ]);
    }

    public static function boot(): void
    {
        add_action('init', [self::class, 'register']);
    }
}
