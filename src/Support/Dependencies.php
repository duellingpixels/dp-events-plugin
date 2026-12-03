<?php

declare(strict_types=1);

namespace DpEvents\Support;

defined('ABSPATH') || exit;

final class Dependencies
{
    /** User meta flag: this user has dismissed the "newsletter plugin not active" notice. */
    public const DISMISS_META = 'dp_events_newsletter_notice_dismissed';
    /** Query arg and nonce action for the notice's "Dismiss" link. */
    public const DISMISS_ACTION = 'dp_events_dismiss_newsletter_notice';

    public static function boot(): void
    {
        add_action('admin_notices', [self::class, 'maybeNotice']);
        add_action('admin_init', [self::class, 'maybeDismiss']);
    }

    /** Handle the "Dismiss" link: remember the choice for the current user, then reload without the query args. */
    public static function maybeDismiss(): void
    {
        if (!isset($_GET[self::DISMISS_ACTION])) {
            return;
        }
        check_admin_referer(self::DISMISS_ACTION);
        update_user_meta(get_current_user_id(), self::DISMISS_META, '1');
        wp_safe_redirect(remove_query_arg([self::DISMISS_ACTION, '_wpnonce']));
        exit;
    }

    public static function newsletterActive(): bool
    {
        return class_exists('\\DpemailWP\\Services\\EmailServiceFactory');
    }

    public static function maybeNotice(): void
    {
        if (!self::newsletterActive()) {
            // Dismissed per user. The same status stays visible under Events → Settings.
            if (get_user_meta(get_current_user_id(), self::DISMISS_META, true) === '1') {
                return;
            }
            $dismissUrl = wp_nonce_url(add_query_arg(self::DISMISS_ACTION, '1'), self::DISMISS_ACTION);
            echo '<div class="notice notice-warning"><p>'
                . esc_html__('DP Events: the "DP Email Newsletter" plugin is not active. Registrations are still recorded, but confirmation emails fall back to default WordPress mail and newsletter opt-in is disabled.', 'dp-events')
                . ' <a href="' . esc_url($dismissUrl) . '">' . esc_html__('Dismiss', 'dp-events') . '</a>'
                . '</p></div>';
            return;
        }

        // Newsletter is active but predates the tagging API (2.8.6+): opt-in still works,
        // but per-location subscriber tagging is silently unavailable. Warn the admin.
        $subscriber = new \DpEvents\Newsletter\Subscriber();
        if ($subscriber->isAvailable() && !$subscriber->supportsTagging()) {
            echo '<div class="notice notice-warning"><p>'
                . esc_html__('DP Events: your "DP Email Newsletter" version is too old for location tagging — please update it to 2.8.6 or later. Newsletter opt-in still works, but registrants are not tagged by location.', 'dp-events')
                . '</p></div>';
        }
    }
}
