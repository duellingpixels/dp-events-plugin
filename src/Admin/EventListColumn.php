<?php
declare(strict_types=1);

namespace DpEvents\Admin;

use DpEvents\PostType\EventMeta;
use DpEvents\PostType\EventPostType;
use DpEvents\PostType\MultiVenueRepository;

defined('ABSPATH') || exit;

final class EventListColumn
{
    public static function boot(): void
    {
        $instance = new self();
        add_filter('manage_' . EventPostType::SLUG . '_posts_columns', [$instance, 'columns']);
        add_action('manage_' . EventPostType::SLUG . '_posts_custom_column', [$instance, 'render'], 10, 2);
    }

    /**
     * @param array<string,string> $columns
     * @return array<string,string>
     */
    public function columns(array $columns): array
    {
        $columns['dp_multivenue'] = __('Multi-venue', 'dp-events');
        return $columns;
    }

    public function render(string $column, int $postId): void
    {
        if ($column !== 'dp_multivenue') {
            return;
        }
        if (EventMeta::isParent($postId)) {
            $count = count((new MultiVenueRepository())->allChildren($postId));
            printf(
                /* translators: %d: number of child locations */
                esc_html(_n('Multi-venue parent · %d location', 'Multi-venue parent · %d locations', $count, 'dp-events')),
                (int) $count
            );
            return;
        }
        $parentId = EventMeta::parentEvent($postId);
        if ($parentId > 0) {
            $parent = get_post($parentId);
            if ($parent === null) {
                echo '↳ ' . esc_html__('Orphaned location', 'dp-events');
                return;
            }
            printf(
                '↳ %s <a href="%s"><em>%s</em></a>',
                esc_html__('Child of', 'dp-events'),
                esc_url(admin_url('post.php?post=' . $parentId . '&action=edit')),
                esc_html(get_the_title($parent))
            );
            return;
        }
        echo '—';
    }
}
