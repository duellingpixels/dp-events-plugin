<?php
declare(strict_types=1);
namespace DpEvents\Tests\Integration\PostType;

use DpEvents\PostType\EventMeta;
use DpEvents\PostType\SessionRepository;
use WP_UnitTestCase;

final class EffectiveSessionsTest extends WP_UnitTestCase
{
    private function event(): int
    {
        return self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish']);
    }

    public function test_uses_own_sessions_when_present(): void
    {
        $repo = new SessionRepository();
        $parent = $this->event();
        $child = $this->event();
        update_post_meta($child, EventMeta::PARENT_EVENT, (string) $parent);
        $repo->replaceForEvent($parent, [['starts_at' => '2026-09-01 00:00:00', 'ends_at' => '2026-09-01 01:00:00', 'location' => 'P']]);
        $repo->replaceForEvent($child, [['starts_at' => '2026-09-02 00:00:00', 'ends_at' => '2026-09-02 01:00:00', 'location' => 'C']]);
        $eff = $repo->effectiveForEvent($child);
        self::assertCount(1, $eff);
        self::assertSame('C', $eff[0]->location);
    }

    public function test_inherits_parent_sessions_when_child_has_none(): void
    {
        $repo = new SessionRepository();
        $parent = $this->event();
        $child = $this->event();
        update_post_meta($child, EventMeta::PARENT_EVENT, (string) $parent);
        $repo->replaceForEvent($parent, [['starts_at' => '2026-09-01 00:00:00', 'ends_at' => '2026-09-01 01:00:00', 'location' => 'P']]);
        $eff = $repo->effectiveForEvent($child);
        self::assertCount(1, $eff);
        self::assertSame('P', $eff[0]->location);
    }

    public function test_empty_when_neither_child_nor_parent_has_sessions(): void
    {
        $repo = new SessionRepository();
        $child = $this->event();
        self::assertSame([], $repo->effectiveForEvent($child));
    }
}
