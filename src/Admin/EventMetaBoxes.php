<?php

declare(strict_types=1);

namespace DpEvents\Admin;

use DateTimeImmutable;
use DateTimeZone;
use DpEvents\PostType\EventMeta;
use DpEvents\PostType\EventPostType;
use DpEvents\PostType\SessionRepository;
use DpEvents\Registration\CapacityRepository;

defined('ABSPATH') || exit;

final class EventMetaBoxes
{
    public static function boot(): void
    {
        add_action('add_meta_boxes', [self::class, 'register']);
        add_action('save_post_' . EventPostType::SLUG, [self::class, 'save'], 10, 1);
        add_action('admin_enqueue_scripts', [self::class, 'assets']);
    }

    public static function register(): void
    {
        add_meta_box('dp_event_details', __('Event Details', 'dp-events'), [self::class, 'renderDetails'], EventPostType::SLUG, 'normal', 'high');
    }

    public static function assets(string $hook): void
    {
        $screen = get_current_screen();
        if (!$screen || $screen->post_type !== EventPostType::SLUG) {
            return;
        }
        wp_enqueue_script('dp-events-admin', DP_EVENTS_URL . 'assets/admin/event-edit.js', [], DP_EVENTS_VERSION, true);
        wp_enqueue_style('dp-events-admin', DP_EVENTS_URL . 'assets/admin/event-edit.css', [], DP_EVENTS_VERSION);
    }

    public static function renderDetails(\WP_Post $post): void
    {
        wp_nonce_field('dp_events_save_event', 'dp_events_meta_nonce');
        $capacity = (new CapacityRepository())->state($post->ID)['capacity'];
        $sessions = (new SessionRepository())->forEvent($post->ID);
        $questions = EventMeta::questions($post->ID);
        include DP_EVENTS_PATH . 'templates/admin/event-details.php';
    }

    public static function save(int $postId): void
    {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if (!isset($_POST['dp_events_meta_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash((string) $_POST['dp_events_meta_nonce'])), 'dp_events_save_event')) {
            return;
        }
        // 'edit_dp_event' is the meta cap (mapped by map_meta_cap to the right primitive,
        // e.g. edit_published_dp_events). Do NOT add it to Capabilities::all() as a role cap.
        if (!current_user_can('edit_dp_event', $postId)) {
            return;
        }
        self::saveFromArray($postId, wp_unslash($_POST)); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified above
    }

    /** @param array<string,mixed> $data */
    public static function saveFromArray(int $postId, array $data): void
    {
        $capacity = max(0, (int) ($data['dp_capacity'] ?? 0));
        (new CapacityRepository())->setCapacity($postId, $capacity);

        update_post_meta($postId, EventMeta::REGISTRATION_OPEN, empty($data['dp_registration_open']) ? '0' : '1');
        update_post_meta($postId, EventMeta::REMINDER_OFFSET, (string) max(0, (int) ($data['dp_reminder_offset'] ?? 0)));
        update_post_meta($postId, EventMeta::CLOSE_DATE, self::closeDateToUtc((string) ($data['dp_close_date'] ?? '')));
        update_post_meta($postId, EventMeta::LANDING_URL, esc_url_raw((string) ($data['dp_landing_url'] ?? '')));

        // Sessions: convert datetime-local (site tz) → UTC.
        $sessions = [];
        foreach ((array) ($data['dp_sessions'] ?? []) as $row) {
            $start = (string) ($row['starts_at'] ?? '');
            $end = (string) ($row['ends_at'] ?? '');
            if ($start === '' || $end === '') {
                continue;
            }
            $sessions[] = [
                'starts_at' => self::toUtc($start),
                'ends_at' => self::toUtc($end),
                'location' => sanitize_text_field((string) ($row['location'] ?? '')),
            ];
        }
        (new SessionRepository())->replaceForEvent($postId, $sessions);

        // Questions.
        $questions = [];
        foreach ((array) ($data['dp_questions'] ?? []) as $row) {
            $label = sanitize_text_field((string) ($row['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $key = sanitize_key((string) ($row['key'] ?? '')) ?: sanitize_key($label);
            $options = array_values(array_filter(array_map('trim', explode(',', (string) ($row['options'] ?? '')))));
            $questions[] = [
                'key' => $key,
                'label' => $label,
                'type' => in_array($row['type'] ?? 'text', ['text', 'textarea', 'select', 'radio', 'checkbox'], true) ? (string) $row['type'] : 'text',
                'required' => !empty($row['required']),
                'options' => $options,
            ];
        }
        update_post_meta($postId, EventMeta::QUESTIONS, wp_json_encode($questions));

        // Location fields.
        update_post_meta($postId, EventMeta::LOCATION_TYPE,
            ($data['dp_location_type'] ?? 'physical') === 'online' ? 'online' : 'physical');
        update_post_meta($postId, EventMeta::LOCATION_DEFAULT,
            sanitize_text_field((string) ($data['dp_location_address'] ?? '')));
        update_post_meta($postId, EventMeta::LOCATION_JOIN_URL,
            esc_url_raw((string) ($data['dp_location_join_url'] ?? '')));
        update_post_meta($postId, EventMeta::LOCATION_DETAILS,
            wp_kses_post((string) ($data['dp_location_details'] ?? '')));
        update_post_meta($postId, EventMeta::LOCATION_TAG,
            sanitize_text_field((string) ($data['dp_location_tag'] ?? '')));
        $tz = (string) ($data['dp_timezone'] ?? '');
        update_post_meta($postId, EventMeta::TIMEZONE,
            in_array($tz, timezone_identifiers_list(), true) ? $tz : '');
        update_post_meta($postId, EventMeta::ALLOW_WAITLIST,
            empty($data['dp_allow_waitlist']) ? '0' : '1');
        update_post_meta($postId, EventMeta::LOCATION_ORDER,
            (string) max(0, (int) ($data['dp_location_order'] ?? 0)));
        update_post_meta($postId, EventMeta::REQUIRE_TURNSTILE,
            empty($data['dp_require_turnstile']) ? '0' : '1');
        update_post_meta($postId, EventMeta::EMAIL_CONFIRMATION,
            wp_kses_post((string) ($data['dp_email_confirmation'] ?? '')));
        update_post_meta($postId, EventMeta::EMAIL_WAITLIST,
            wp_kses_post((string) ($data['dp_email_waitlist'] ?? '')));
        update_post_meta($postId, EventMeta::EMAIL_REMINDER,
            wp_kses_post((string) ($data['dp_email_reminder'] ?? '')));
        update_post_meta($postId, EventMeta::IS_PARENT,
            empty($data['dp_is_parent']) ? '0' : '1');
        update_post_meta($postId, EventMeta::PARENT_EVENT,
            (string) max(0, (int) ($data['dp_parent_event'] ?? 0)));

        // Description → post_content. Unhook save() so wp_update_post() doesn't recurse.
        if (array_key_exists('dp_description', $data)) {
            remove_action('save_post_' . EventPostType::SLUG, [self::class, 'save'], 10);
            try {
                wp_update_post([
                    'ID' => $postId,
                    'post_content' => wp_kses_post((string) $data['dp_description']),
                ]);
            } finally {
                add_action('save_post_' . EventPostType::SLUG, [self::class, 'save'], 10, 1);
            }
        }

        do_action('dp_events_event_saved', $postId);
    }

    /**
     * Registration close date: datetime-local (site tz) → UTC 'Y-m-d H:i:s',
     * the format EventMeta::closeDateUtc() readers expect. Blank or unreadable
     * input stores '' (no close date).
     */
    private static function closeDateToUtc(string $datetimeLocal): string
    {
        $datetimeLocal = trim($datetimeLocal);
        if ($datetimeLocal === '') {
            return '';
        }
        try {
            return self::toUtc($datetimeLocal);
        } catch (\Exception $e) {
            return '';
        }
    }

    private static function toUtc(string $datetimeLocal): string
    {
        // datetime-local has no seconds; normalise.
        $dt = new DateTimeImmutable($datetimeLocal, wp_timezone());

        return $dt->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
