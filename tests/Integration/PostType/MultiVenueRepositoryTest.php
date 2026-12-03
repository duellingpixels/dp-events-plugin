<?php
declare(strict_types=1);
namespace DpEvents\Tests\Integration\PostType;

use DpEvents\PostType\EventMeta;
use DpEvents\PostType\MultiVenueRepository;
use WP_UnitTestCase;

final class MultiVenueRepositoryTest extends WP_UnitTestCase
{
    private function makeParent(): int
    {
        $id = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
        update_post_meta($id, EventMeta::IS_PARENT, '1');
        return $id;
    }

    private function makeChild(int $parent, int $order, string $status = 'publish', string $tag = 'syd'): int
    {
        $id = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => $status]);
        update_post_meta($id, EventMeta::PARENT_EVENT, (string) $parent);
        update_post_meta($id, EventMeta::LOCATION_ORDER, (string) $order);
        update_post_meta($id, EventMeta::LOCATION_TAG, $tag);
        return $id;
    }

    public function test_published_children_returned_in_order(): void
    {
        $repo = new MultiVenueRepository();
        $parent = $this->makeParent();
        $b = $this->makeChild($parent, 2, 'publish', 'mel');
        $a = $this->makeChild($parent, 1, 'publish', 'syd');
        $draft = $this->makeChild($parent, 3, 'draft', 'bne');

        $published = $repo->publishedChildren($parent);
        self::assertSame([$a, $b], array_map(static fn ($p) => $p->ID, $published));

        $all = $repo->allChildren($parent);
        self::assertContains($draft, array_map(static fn ($p) => $p->ID, $all));
    }

    public function test_is_parent_and_child_belongs(): void
    {
        $repo = new MultiVenueRepository();
        $parent = $this->makeParent();
        $child = $this->makeChild($parent, 1);
        self::assertTrue($repo->isParent($parent));
        self::assertFalse($repo->isParent($child));
        self::assertTrue($repo->childBelongsToParent($child, $parent));
        self::assertFalse($repo->childBelongsToParent($child, $parent + 999));
    }

    public function test_event_ids_with_tag(): void
    {
        $repo = new MultiVenueRepository();
        $parent = $this->makeParent();
        $c1 = $this->makeChild($parent, 1, 'publish', 'syd');
        $c2 = $this->makeChild($parent, 2, 'publish', 'syd');
        $c3 = $this->makeChild($parent, 3, 'publish', 'mel');
        $ids = $repo->eventIdsWithTag('syd');
        sort($ids);
        $expected = [$c1, $c2];
        sort($expected);
        self::assertSame($expected, $ids);
        self::assertNotContains($c3, $ids);
    }
}
