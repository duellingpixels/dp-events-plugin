<?php
declare(strict_types=1);

namespace DpEvents\Rest;

use DpEvents\PostType\EventMeta;
use DpEvents\PostType\EventPostType;
use DpEvents\PostType\MultiVenueRepository;
use DpEvents\Registration\CapacityRepository;
use WP_REST_Request;
use WP_REST_Response;

defined('ABSPATH') || exit;

final class MultiVenueController
{
    public const NAMESPACE = 'dp-events/v1';

    public function boot(): void
    {
        add_action('rest_api_init', [$this, 'registerRoutes']);
    }

    public function registerRoutes(): void
    {
        register_rest_route(self::NAMESPACE, '/multivenue/(?P<id>\d+)/capacity', [
            'methods' => 'GET',
            'callback' => [$this, 'capacity'],
            'permission_callback' => '__return_true',
            'args' => ['id' => ['validate_callback' => static fn ($v): bool => is_numeric($v)]],
        ]);
        register_rest_route(self::NAMESPACE, '/multivenue-parents', [
            'methods' => 'GET',
            'callback' => [$this, 'parents'],
            'permission_callback' => static fn (): bool => current_user_can('edit_dp_events'),
        ]);
    }

    public function capacity(WP_REST_Request $request): WP_REST_Response
    {
        $parentId = (int) $request['id'];
        if (get_post_type($parentId) !== EventPostType::SLUG || !EventMeta::isParent($parentId)) {
            return new WP_REST_Response(['error' => 'not_found'], 404);
        }
        $capRepo = new CapacityRepository();
        $locations = [];
        foreach ((new MultiVenueRepository())->publishedChildren($parentId) as $child) {
            $state = $capRepo->state($child->ID);
            $closed = !EventMeta::registrationOpen($child->ID) || $this->pastClose($child->ID);
            $status = $closed
                ? 'closed'
                : ($state['capacity'] > 0 && $state['confirmed_count'] >= $state['capacity'] ? 'full' : 'open');
            $locations[] = [
                'event_id' => $child->ID,
                'capacity' => $state['capacity'],
                'confirmed_count' => $state['confirmed_count'],
                'spots_left' => $state['spots_left'] === PHP_INT_MAX ? null : $state['spots_left'],
                'state' => $status,
                'allow_waitlist' => EventMeta::allowWaitlist($child->ID),
            ];
        }
        $response = new WP_REST_Response([
            'parent_id' => $parentId,
            'locations' => $locations,
            'nonce' => wp_create_nonce('wp_rest'),
        ], 200);
        $response->header('Cache-Control', 'no-store, max-age=0');
        return $response;
    }

    public function parents(WP_REST_Request $request): WP_REST_Response
    {
        $posts = get_posts([
            'post_type' => EventPostType::SLUG,
            'post_status' => ['publish', 'draft', 'private'],
            'numberposts' => 100,
            'meta_key' => EventMeta::IS_PARENT,
            'meta_value' => '1',
        ]);
        $out = array_map(static fn ($p): array => ['id' => $p->ID, 'title' => get_the_title($p)], $posts);
        return new WP_REST_Response($out, 200);
    }

    private function pastClose(int $eventId): bool
    {
        $close = EventMeta::closeDateUtc($eventId);
        return $close !== null && strtotime($close . ' UTC') < time();
    }
}
