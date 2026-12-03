<?php

declare(strict_types=1);

namespace DpEvents\Admin;

use DpEvents\PostType\EventPostType;
use DpEvents\Support\Dependencies;

defined('ABSPATH') || exit;

final class SettingsPage
{
    public const OPTION = 'dp_events_settings';

    public static function boot(): void
    {
        add_action('admin_menu', [self::class, 'menu']);
        add_action('admin_init', [self::class, 'register']);
    }

    public static function menu(): void
    {
        add_submenu_page(
            'edit.php?post_type=' . EventPostType::SLUG,
            __('Settings', 'dp-events'),
            __('Settings', 'dp-events'),
            'manage_options',
            'dp-events-settings',
            [self::class, 'render']
        );
    }

    public static function register(): void
    {
        register_setting('dp_events_settings_group', self::OPTION, [
            'type' => 'object',
            'sanitize_callback' => [self::class, 'sanitize'],
            'default' => ['default_reminder_offset' => 24],
        ]);
    }

    /**
     * @param array<string,mixed> $value
     * @return array<string,mixed>
     */
    public static function sanitize($value): array
    {
        return [
            'default_reminder_offset' => max(0, (int) ($value['default_reminder_offset'] ?? 0)),
        ];
    }

    /**
     * Reminder offset (hours) used to prefill the "Reminder" field of an event
     * that has never had one saved. Falls back to 24, the value the settings
     * screen shows before anything is saved.
     */
    public static function defaultReminderOffset(): int
    {
        $settings = get_option(self::OPTION);
        if (!is_array($settings) || !isset($settings['default_reminder_offset'])) {
            return 24;
        }

        return max(0, (int) $settings['default_reminder_offset']);
    }

    public static function render(): void
    {
        $settings = get_option(self::OPTION);
        echo '<div class="wrap"><h1>' . esc_html__('DP Events Settings', 'dp-events') . '</h1>';
        echo '<p>' . (Dependencies::newsletterActive()
            ? esc_html__('DP Email Newsletter: active ✓', 'dp-events')
            : esc_html__('DP Email Newsletter: not active — using WordPress default mail.', 'dp-events')) . '</p>';
        echo '<form method="post" action="options.php">';
        settings_fields('dp_events_settings_group');
        echo '<table class="form-table">';
        echo '<tr><th>' . esc_html__('Default reminder (hours before)', 'dp-events') . '</th><td><input type="number" min="0" name="' . esc_attr(self::OPTION) . '[default_reminder_offset]" value="' . esc_attr((string) ($settings['default_reminder_offset'] ?? 24)) . '" /></td></tr>';
        echo '</table>';
        echo '<p class="description">' . esc_html__('Sender name and address for transactional emails are managed by DP Email Newsletter.', 'dp-events') . '</p>';
        submit_button();
        echo '</form></div>';
    }
}
