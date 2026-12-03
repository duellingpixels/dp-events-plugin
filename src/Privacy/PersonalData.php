<?php

declare(strict_types=1);

namespace DpEvents\Privacy;

use DpEvents\Database\Tables;
use DpEvents\Registration\CapacityRepository;
use DpEvents\Registration\Registrar;
use DpEvents\Registration\RegistrationRepository;

defined('ABSPATH') || exit;

final class PersonalData
{
    public static function boot(): void
    {
        add_filter('wp_privacy_personal_data_exporters', [self::class, 'registerExporter']);
        add_filter('wp_privacy_personal_data_erasers', [self::class, 'registerEraser']);
    }

    /**
     * @param array<string,mixed> $exporters
     * @return array<string,mixed>
     */
    public static function registerExporter(array $exporters): array
    {
        $exporters['dp-events'] = [
            'exporter_friendly_name' => __('DP Events', 'dp-events'),
            'callback' => [self::class, 'export'],
        ];

        return $exporters;
    }

    /**
     * @param array<string,mixed> $erasers
     * @return array<string,mixed>
     */
    public static function registerEraser(array $erasers): array
    {
        $erasers['dp-events'] = [
            'eraser_friendly_name' => __('DP Events', 'dp-events'),
            'callback' => [self::class, 'erase'],
        ];

        return $erasers;
    }

    /** @return array{data:list<array<string,mixed>>,done:bool} */
    public static function export(string $email, int $page = 1): array
    {
        global $wpdb;
        $table = Tables::registrations($wpdb->prefix);
        $rows = $wpdb->get_results($wpdb->prepare("SELECT * FROM {$table} WHERE email = %s", $email), ARRAY_A) ?: [];

        $items = [];
        foreach ($rows as $row) {
            $event = get_post((int) $row['event_id']);
            $items[] = [
                'group_id' => 'dp-events',
                'group_label' => __('Event registrations', 'dp-events'),
                'item_id' => 'dp-registration-' . $row['id'],
                'data' => [
                    ['name' => __('Event', 'dp-events'), 'value' => $event ? $event->post_title : $row['event_id']],
                    ['name' => __('Name', 'dp-events'), 'value' => trim($row['first_name'] . ' ' . $row['last_name'])],
                    ['name' => __('Email', 'dp-events'), 'value' => $row['email']],
                    ['name' => __('Status', 'dp-events'), 'value' => $row['status']],
                ],
            ];
        }

        return ['data' => $items, 'done' => true];
    }

    /** @return array{items_removed:bool,items_retained:bool,messages:list<string>,done:bool} */
    public static function erase(string $email, int $page = 1): array
    {
        global $wpdb;
        $table = Tables::registrations($wpdb->prefix);
        $rows = $wpdb->get_results($wpdb->prepare("SELECT id, event_id, status FROM {$table} WHERE email = %s", $email), ARRAY_A) ?: [];

        $repo = new RegistrationRepository();
        $registrar = new Registrar(new CapacityRepository(), $repo);
        $removed = false;
        foreach ($rows as $row) {
            // Cancel (frees capacity + promotes) then anonymise the row.
            $registrar->cancelById((int) $row['id']);
            $wpdb->update(
                $table,
                ['first_name' => '', 'last_name' => '', 'email' => 'anonymised-' . $row['id'] . '@example.invalid', 'user_id' => 0],
                ['id' => (int) $row['id']]
            );
            $wpdb->delete(Tables::registrationMeta($wpdb->prefix), ['registration_id' => (int) $row['id']]);
            $removed = true;
        }

        return ['items_removed' => $removed, 'items_retained' => false, 'messages' => [], 'done' => true];
    }
}
