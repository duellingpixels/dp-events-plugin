<?php

declare(strict_types=1);

namespace DpEvents\Admin;

use DpEvents\Email\InviteService;
use DpEvents\Email\Mailer;
use DpEvents\PostType\EventMeta;
use DpEvents\PostType\EventPostType;
use DpEvents\PostType\MultiVenueRepository;
use DpEvents\PostType\SessionRepository;
use DpEvents\Registration\CapacityRepository;
use DpEvents\Registration\Registrar;
use DpEvents\Registration\RegistrationRepository;
use DpEvents\Registration\Status;

defined('ABSPATH') || exit;

final class RegistrationsPage
{
    public static function boot(): void
    {
        add_action('admin_menu', [self::class, 'menu']);
        add_action('admin_init', [self::class, 'handleActions']);
    }

    public static function menu(): void
    {
        add_submenu_page(
            'edit.php?post_type=' . EventPostType::SLUG,
            __('Registrations', 'dp-events'),
            __('Registrations', 'dp-events'),
            'edit_dp_events',
            'dp-events-registrations',
            [self::class, 'render']
        );
    }

    public static function handleActions(): void
    {
        if (!isset($_GET['page']) || $_GET['page'] !== 'dp-events-registrations') {
            return;
        }
        if (!current_user_can('edit_dp_events')) {
            return;
        }
        $eventId = isset($_GET['event_id']) ? (int) $_GET['event_id'] : 0;

        // CSV export.
        if (isset($_GET['dp_action']) && $_GET['dp_action'] === 'export' && check_admin_referer('dp_events_export')) {
            (new CsvExporter())->stream($eventId);
        }

        // Row actions.
        if (isset($_GET['dp_action'], $_GET['registration']) && check_admin_referer('dp_events_reg_action')) {
            $registrationId = (int) $_GET['registration'];
            $repo = new RegistrationRepository();
            if ($_GET['dp_action'] === 'cancel') {
                (new Registrar(new CapacityRepository(), $repo))->cancelById($registrationId);
            } elseif ($_GET['dp_action'] === 'resend') {
                $registration = $repo->get($registrationId);
                if ($registration !== null) {
                    $invite = new InviteService(new Mailer(), new SessionRepository());
                    $registration->status === Status::Waitlisted
                        ? $invite->sendWaitlist($registration)
                        : $invite->sendConfirmation($registration);
                }
            }
            wp_safe_redirect(admin_url('edit.php?post_type=dp_event&page=dp-events-registrations&event_id=' . $eventId));
            exit;
        }

        // Broadcast.
        if (isset($_POST['dp_broadcast']) && check_admin_referer('dp_events_broadcast')) {
            self::broadcast($eventId, sanitize_text_field(wp_unslash((string) $_POST['dp_subject'])), wp_kses_post(wp_unslash((string) $_POST['dp_message'])));
            wp_safe_redirect(admin_url('edit.php?post_type=dp_event&page=dp-events-registrations&event_id=' . $eventId . '&dp_sent=1'));
            exit;
        }
    }

    private static function broadcast(int $eventId, string $subject, string $message): void
    {
        $repo = new RegistrationRepository();
        $mailer = new Mailer();
        if (EventMeta::isParent($eventId)) {
            $childIds = array_map(static fn ($p) => (int) $p->ID, (new MultiVenueRepository())->allChildren($eventId));
            $registrations = $repo->forEvents($childIds, [Status::Confirmed]);
        } else {
            $registrations = $repo->forEvent($eventId, [Status::Confirmed]);
        }
        foreach ($registrations as $registration) {
            $mailer->send($registration->email, $subject, $message);
        }
    }

    public static function render(): void
    {
        $eventId = isset($_GET['event_id']) ? (int) $_GET['event_id'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        echo '<div class="wrap"><h1>' . esc_html__('Event Registrations', 'dp-events') . '</h1>';

        if ($eventId <= 0) {
            self::renderOverview();
            echo '</div>';

            return;
        }

        $capacityRepo = new CapacityRepository();
        if (EventMeta::isParent($eventId)) {
            $mvRepo = new MultiVenueRepository();
            foreach ($mvRepo->allChildren($eventId) as $child) {
                $childState = $capacityRepo->state($child->ID);
                echo '<p><strong>' . esc_html($child->post_title) . '</strong>: ' . sprintf(
                    esc_html__('Confirmed: %1$d / %2$s · Waitlist: %3$d', 'dp-events'),
                    (int) $childState['confirmed_count'],
                    $childState['capacity'] === 0 ? '∞' : (string) $childState['capacity'],
                    (int) $childState['waitlist_count']
                ) . '</p>';
            }
        } else {
            $state = $capacityRepo->state($eventId);
            echo '<p>' . sprintf(
                esc_html__('Confirmed: %1$d / %2$s · Waitlist: %3$d', 'dp-events'),
                (int) $state['confirmed_count'],
                $state['capacity'] === 0 ? '∞' : (string) $state['capacity'],
                (int) $state['waitlist_count']
            ) . '</p>';
        }

        $exportUrl = wp_nonce_url(
            admin_url('edit.php?post_type=dp_event&page=dp-events-registrations&event_id=' . $eventId . '&dp_action=export'),
            'dp_events_export'
        );
        echo '<p><a class="button" href="' . esc_url($exportUrl) . '">' . esc_html__('Export CSV', 'dp-events') . '</a></p>';

        $table = new RegistrationsTable($eventId);
        $table->prepare_items();

        // Filters + search form.
        echo '<form method="get">';
        echo '<input type="hidden" name="post_type" value="dp_event" />';
        echo '<input type="hidden" name="page" value="dp-events-registrations" />';
        echo '<input type="hidden" name="event_id" value="' . esc_attr((string) $eventId) . '" />';
        if (EventMeta::isParent($eventId)) {
            $selectedLoc = isset($_GET['dp_location']) ? (int) $_GET['dp_location'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
            echo '<select name="dp_location"><option value="">' . esc_html__('All locations', 'dp-events') . '</option>';
            foreach ($mvRepo->allChildren($eventId) as $child) {
                echo '<option value="' . esc_attr((string) $child->ID) . '"' . selected($selectedLoc, $child->ID, false) . '>' . esc_html($child->post_title) . '</option>';
            }
            echo '</select> ';
        }
        $selectedStatus = isset($_GET['dp_status']) ? sanitize_key((string) $_GET['dp_status']) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        echo '<select name="dp_status">';
        echo '<option value=""' . selected($selectedStatus, '', false) . '>' . esc_html__('All statuses', 'dp-events') . '</option>';
        echo '<option value="confirmed"' . selected($selectedStatus, 'confirmed', false) . '>' . esc_html__('Confirmed', 'dp-events') . '</option>';
        echo '<option value="waitlisted"' . selected($selectedStatus, 'waitlisted', false) . '>' . esc_html__('Waitlisted', 'dp-events') . '</option>';
        echo '<option value="cancelled"' . selected($selectedStatus, 'cancelled', false) . '>' . esc_html__('Cancelled', 'dp-events') . '</option>';
        echo '</select> ';
        $table->search_box(__('Search', 'dp-events'), 'dp-reg-search');
        echo '</form>';

        $table->display();

        self::renderBroadcastForm($eventId);
        echo '</div>';
    }

    private static function renderOverview(): void
    {
        $events = get_posts(['post_type' => EventPostType::SLUG, 'numberposts' => 100, 'post_status' => 'any']);
        $mvRepo = new MultiVenueRepository();
        $parents = [];
        $standalones = [];
        foreach ($events as $event) {
            if (EventMeta::isParent($event->ID)) {
                $parents[] = $event;
            } elseif (EventMeta::parentEvent($event->ID) === 0) {
                $standalones[] = $event;
            }
            // Children of a parent are shown nested under their parent — skip them here.
        }

        if ($parents === [] && $standalones === []) {
            $newUrl = admin_url('post-new.php?post_type=' . EventPostType::SLUG);
            echo '<p>' . esc_html__('No events yet.', 'dp-events')
                . ' <a href="' . esc_url($newUrl) . '">' . esc_html__('Create your first event', 'dp-events') . '</a></p>';

            return;
        }

        echo '<style>
            .dp-reg-overview .dp-reg-name a { text-decoration: none; font-weight: 600; }
            .dp-reg-overview .dp-reg-child .dp-reg-name { padding-left: 1.5em; }
            .dp-reg-overview .dp-reg-child .dp-reg-name a { font-weight: 400; }
            .dp-reg-overview .dp-reg-child td { background: #fbfbfc; }
            .dp-reg-overview .dp-reg-num { text-align: right; white-space: nowrap; }
            .dp-reg-status { font-weight: 600; }
            .dp-reg-status .dp-dot { font-size: 1.1em; line-height: 0; }
            .dp-reg-status--open .dp-dot { color: #46b450; }
            .dp-reg-status--closed .dp-dot { color: #b0b0b0; }
            .dp-reg-status--draft .dp-dot { color: #dba617; }
        </style>';

        echo '<table class="wp-list-table widefat fixed striped dp-reg-overview"><thead><tr>';
        echo '<th>' . esc_html__('Event', 'dp-events') . '</th>';
        echo '<th>' . esc_html__('Status', 'dp-events') . '</th>';
        echo '<th>' . esc_html__('Next session', 'dp-events') . '</th>';
        echo '<th class="dp-reg-num">' . esc_html__('Confirmed', 'dp-events') . '</th>';
        echo '<th class="dp-reg-num">' . esc_html__('Waitlist', 'dp-events') . '</th>';
        echo '<th>' . esc_html__('Action', 'dp-events') . '</th>';
        echo '</tr></thead><tbody>';

        foreach ($parents as $parent) {
            self::renderOverviewRow($parent, true, false);
            foreach ($mvRepo->allChildren($parent->ID) as $child) {
                self::renderOverviewRow($child, false, true);
            }
        }
        foreach ($standalones as $event) {
            self::renderOverviewRow($event, false, false);
        }

        echo '</tbody></table>';
    }

    private static function renderOverviewRow(\WP_Post $event, bool $isParent, bool $isChild): void
    {
        $eventId = (int) $event->ID;
        $stats = $isParent ? self::aggregateStats($eventId) : self::eventStats($eventId);
        $viewUrl = admin_url('edit.php?post_type=dp_event&page=dp-events-registrations&event_id=' . $eventId);

        echo '<tr class="' . ($isChild ? 'dp-reg-child' : '') . '">';

        // Event name (linked).
        echo '<td class="dp-reg-name">';
        if ($isChild) {
            echo '<span aria-hidden="true">↳ </span>';
        }
        echo '<a href="' . esc_url($viewUrl) . '">' . esc_html($event->post_title) . '</a>';
        if ($isParent) {
            echo ' <span class="description">' . esc_html__('(multi-venue)', 'dp-events') . '</span>';
        }
        echo '</td>';

        // Status.
        echo '<td>' . self::statusBadge($event, (bool) $stats['open']) . '</td>';

        // Next session.
        echo '<td>' . esc_html(self::nextSessionLabel($eventId)) . '</td>';

        // Confirmed / capacity.
        echo '<td class="dp-reg-num">' . esc_html($stats['confirmed'] . ' / ' . $stats['capacity']) . '</td>';

        // Waitlist.
        echo '<td class="dp-reg-num">' . esc_html((string) $stats['waitlist']) . '</td>';

        // Action.
        echo '<td><a class="button button-small" href="' . esc_url($viewUrl) . '">' . esc_html__('View', 'dp-events') . '</a></td>';

        echo '</tr>';
    }

    /**
     * Capacity/waitlist/open state for a single (non-parent) event.
     *
     * @return array{confirmed:int,capacity:string,waitlist:int,open:bool}
     */
    private static function eventStats(int $eventId): array
    {
        $state = (new CapacityRepository())->state($eventId);

        return [
            'confirmed' => (int) $state['confirmed_count'],
            'capacity' => $state['capacity'] === 0 ? '∞' : (string) $state['capacity'],
            'waitlist' => (int) $state['waitlist_count'],
            'open' => self::isOpen($eventId),
        ];
    }

    /**
     * Aggregate stats for a multi-venue parent — summed across its children.
     *
     * @return array{confirmed:int,capacity:string,waitlist:int,open:bool}
     */
    private static function aggregateStats(int $parentId): array
    {
        $capacityRepo = new CapacityRepository();
        $confirmed = 0;
        $waitlist = 0;
        $capacity = 0;
        $hasUnlimited = false;
        $anyOpen = false;
        foreach ((new MultiVenueRepository())->allChildren($parentId) as $child) {
            $state = $capacityRepo->state($child->ID);
            $confirmed += (int) $state['confirmed_count'];
            $waitlist += (int) $state['waitlist_count'];
            if ($state['capacity'] === 0) {
                $hasUnlimited = true;
            } else {
                $capacity += (int) $state['capacity'];
            }
            if (self::isOpen((int) $child->ID)) {
                $anyOpen = true;
            }
        }

        return [
            'confirmed' => $confirmed,
            'capacity' => $hasUnlimited ? '∞' : (string) $capacity,
            'waitlist' => $waitlist,
            'open' => $anyOpen,
        ];
    }

    private static function isOpen(int $eventId): bool
    {
        if (!EventMeta::registrationOpen($eventId)) {
            return false;
        }
        $close = EventMeta::closeDateUtc($eventId);

        return $close === null || strtotime($close . ' UTC') >= time();
    }

    private static function statusBadge(\WP_Post $event, bool $open): string
    {
        if ($event->post_status !== 'publish') {
            $label = ucfirst($event->post_status);

            return '<span class="dp-reg-status dp-reg-status--draft"><span class="dp-dot" aria-hidden="true">●</span> '
                . esc_html($label) . '</span>';
        }
        if ($open) {
            return '<span class="dp-reg-status dp-reg-status--open"><span class="dp-dot" aria-hidden="true">●</span> '
                . esc_html__('Open', 'dp-events') . '</span>';
        }

        return '<span class="dp-reg-status dp-reg-status--closed"><span class="dp-dot" aria-hidden="true">●</span> '
            . esc_html__('Closed', 'dp-events') . '</span>';
    }

    private static function nextSessionLabel(int $eventId): string
    {
        $sessions = (new SessionRepository())->effectiveForEvent($eventId);
        if ($sessions === []) {
            return '—';
        }
        $tz = new \DateTimeZone(EventMeta::timezone($eventId));
        $startLocal = (new \DateTimeImmutable($sessions[0]->startsAtUtc, new \DateTimeZone('UTC')))->setTimezone($tz);

        return (string) wp_date(get_option('date_format'), $startLocal->getTimestamp(), $tz);
    }

    private static function renderBroadcastForm(int $eventId): void
    {
        echo '<h2>' . esc_html__('Email all confirmed attendees', 'dp-events') . '</h2>';
        echo '<form method="post">';
        wp_nonce_field('dp_events_broadcast');
        echo '<p><input type="text" name="dp_subject" class="regular-text" placeholder="' . esc_attr__('Subject', 'dp-events') . '" required /></p>';
        echo '<p><textarea name="dp_message" rows="6" class="large-text" required></textarea></p>';
        echo '<p><button class="button button-primary" name="dp_broadcast" value="1">' . esc_html__('Send', 'dp-events') . '</button></p>';
        echo '</form>';
    }
}
