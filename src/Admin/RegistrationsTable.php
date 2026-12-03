<?php

declare(strict_types=1);

namespace DpEvents\Admin;

use DpEvents\PostType\EventMeta;
use DpEvents\PostType\MultiVenueRepository;
use DpEvents\Registration\Registration;
use DpEvents\Registration\RegistrationRepository;
use DpEvents\Registration\Status;
use WP_List_Table;

defined('ABSPATH') || exit;

if (!class_exists(WP_List_Table::class)) {
    require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

final class RegistrationsTable extends WP_List_Table
{
    public function __construct(private readonly int $eventId)
    {
        parent::__construct(['singular' => 'registration', 'plural' => 'registrations', 'ajax' => false]);
    }

    /** @return array<string,string> */
    public function get_columns(): array
    {
        $cols = ['name' => __('Name', 'dp-events')];
        if (EventMeta::isParent($this->eventId)) {
            $cols['location'] = __('Location', 'dp-events');
        }
        $cols['email'] = __('Email', 'dp-events');
        $cols['status'] = __('Status', 'dp-events');
        $cols['newsletter'] = __('Newsletter', 'dp-events');
        $cols['actions'] = __('Actions', 'dp-events');
        return $cols;
    }

    public function prepare_items(): void
    {
        $repo = new RegistrationRepository();
        if (EventMeta::isParent($this->eventId)) {
            $eventIds = array_map(static fn ($p) => (int) $p->ID, (new MultiVenueRepository())->allChildren($this->eventId));
        } else {
            $eventIds = [$this->eventId];
        }

        $statusParam = isset($_GET['dp_status']) ? sanitize_key((string) $_GET['dp_status']) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $statuses = match ($statusParam) {
            'confirmed' => [Status::Confirmed],
            'waitlisted' => [Status::Waitlisted],
            'cancelled' => [Status::Cancelled],
            default => [Status::Confirmed, Status::Waitlisted, Status::Cancelled],
        };

        $locParam = isset($_GET['dp_location']) ? (int) $_GET['dp_location'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ($locParam > 0 && in_array($locParam, $eventIds, true)) {
            $eventIds = [$locParam];
        }

        $items = $repo->forEvents($eventIds, $statuses);

        $search = isset($_GET['s']) ? strtolower(trim((string) wp_unslash($_GET['s']))) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        if ($search !== '') {
            $items = array_values(array_filter($items, static function ($r) use ($search): bool {
                return str_contains(strtolower($r->firstName . ' ' . $r->lastName), $search)
                    || str_contains(strtolower($r->email), $search);
            }));
        }

        $this->_column_headers = [$this->get_columns(), [], []];
        $this->items = $items;
    }

    /** @param Registration $item */
    public function column_default($item, $column_name): string
    {
        return match ($column_name) {
            'name' => esc_html(trim($item->firstName . ' ' . $item->lastName)),
            'location' => esc_html(get_the_title($item->eventId)),
            'email' => esc_html($item->email),
            'status' => esc_html($item->status->value),
            'newsletter' => $item->subscribedNewsletter ? '✓' : '',
            'actions' => $this->rowActions($item),
            default => '',
        };
    }

    private function rowActions(Registration $item): string
    {
        $base = admin_url('edit.php?post_type=dp_event&page=dp-events-registrations&event_id=' . $this->eventId);
        $resend = wp_nonce_url($base . '&dp_action=resend&registration=' . $item->id, 'dp_events_reg_action');
        $cancel = wp_nonce_url($base . '&dp_action=cancel&registration=' . $item->id, 'dp_events_reg_action');
        $links = ['<a href="' . esc_url($resend) . '">' . esc_html__('Resend', 'dp-events') . '</a>'];
        if ($item->status->isActive()) {
            $links[] = '<a href="' . esc_url($cancel) . '">' . esc_html__('Cancel', 'dp-events') . '</a>';
        }

        return implode(' | ', $links);
    }
}
