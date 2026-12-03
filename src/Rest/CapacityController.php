<?php

declare(strict_types=1);

namespace DpEvents\Rest;

use DpEvents\PostType\EventMeta;
use DpEvents\PostType\EventPostType;
use DpEvents\Registration\CapacityRepository;
use WP_REST_Request;
use WP_REST_Response;

defined('ABSPATH') || exit;

final class CapacityController
{
    public const NAMESPACE = 'dp-events/v1';

    public function boot(): void
    {
        add_action('rest_api_init', [$this, 'registerRoutes']);
    }

    public function registerRoutes(): void
    {
        register_rest_route(self::NAMESPACE, '/events/(?P<id>\d+)/capacity', [
            'methods' => 'GET',
            'callback' => [$this, 'handle'],
            'permission_callback' => '__return_true',
            'args' => [
                'id' => ['validate_callback' => static fn ($v): bool => is_numeric($v)],
            ],
        ]);
    }

    public function handle(WP_REST_Request $request): WP_REST_Response
    {
        $eventId = (int) $request['id'];
        if (get_post_type($eventId) !== EventPostType::SLUG) {
            return new WP_REST_Response(['error' => 'not_found'], 404);
        }

        $state = (new CapacityRepository())->state($eventId);
        $closed = !EventMeta::registrationOpen($eventId) || $this->pastCloseDate($eventId);

        $status = $closed
            ? 'closed'
            : ($state['capacity'] > 0 && $state['confirmed_count'] >= $state['capacity'] ? 'full' : 'open');

        $spotsLeft = $state['spots_left'] === PHP_INT_MAX ? null : $state['spots_left'];

        // Fresh, uncached nonce for the subsequent POST (survives page caching).
        $response = new WP_REST_Response([
            'capacity' => $state['capacity'],
            'confirmed_count' => $state['confirmed_count'],
            'waitlist_count' => $state['waitlist_count'],
            'spots_left' => $spotsLeft,
            'state' => $status,
            'nonce' => wp_create_nonce('wp_rest'),
        ], 200);
        $response->header('Cache-Control', 'no-store, max-age=0');

        return $response;
    }

    private function pastCloseDate(int $eventId): bool
    {
        $close = EventMeta::closeDateUtc($eventId);

        return $close !== null && strtotime($close . ' UTC') < time();
    }
}
