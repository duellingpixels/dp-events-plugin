<?php
declare(strict_types=1);
namespace DpEvents\Tests\Integration\Admin;

use DpEvents\Admin\EventListColumn;
use DpEvents\PostType\EventMeta;
use WP_UnitTestCase;

final class EventListColumnTest extends WP_UnitTestCase
{
    public function test_adds_column(): void
    {
        $cols = (new EventListColumn())->columns(['title' => 'Title', 'date' => 'Date']);
        self::assertArrayHasKey('dp_multivenue', $cols);
    }

    private function renderCell(int $postId): string
    {
        ob_start();
        (new EventListColumn())->render('dp_multivenue', $postId);
        return (string) ob_get_clean();
    }

    public function test_parent_cell_shows_label_and_count(): void
    {
        $parent = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($parent, EventMeta::IS_PARENT, '1');
        $child = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($child, EventMeta::PARENT_EVENT, (string) $parent);

        $out = $this->renderCell($parent);
        self::assertStringContainsString('Multi-venue parent', $out);
        self::assertStringContainsString('1', $out);
    }

    public function test_child_cell_links_to_parent(): void
    {
        $parent = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish',
            'post_title' => 'National Summit']);
        update_post_meta($parent, EventMeta::IS_PARENT, '1');
        $child = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($child, EventMeta::PARENT_EVENT, (string) $parent);

        $out = $this->renderCell($child);
        self::assertStringContainsString('National Summit', $out);
        self::assertStringContainsString('post.php?post=' . $parent, $out);
    }

    public function test_normal_event_shows_dash(): void
    {
        $event = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        self::assertStringContainsString('—', $this->renderCell($event));
    }
}
