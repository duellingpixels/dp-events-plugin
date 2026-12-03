<?php
declare(strict_types=1);
namespace DpEvents\Tests\Integration\Blocks;

use DpEvents\PostType\EventMeta;
use WP_UnitTestCase;

final class MultiVenueRenderTest extends WP_UnitTestCase
{
    private function render(int $parent): string
    {
        $block = ['blockName' => 'dp-events/multivenue-registration',
            'attrs' => ['parentId' => $parent], 'innerBlocks' => [], 'innerHTML' => '', 'innerContent' => []];
        return render_block($block);
    }

    public function test_renders_only_published_children_as_cards_with_inert_panels(): void
    {
        $parent = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish', 'post_title' => 'Summit']);
        update_post_meta($parent, EventMeta::IS_PARENT, '1');
        $syd = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'publish', 'post_title' => 'Sydney']);
        update_post_meta($syd, EventMeta::PARENT_EVENT, (string) $parent);
        update_post_meta($syd, EventMeta::REGISTRATION_OPEN, '1');
        update_post_meta($syd, EventMeta::LOCATION_ORDER, '1');
        $draft = self::factory()->post->create(['post_type' => 'dp_event', 'post_status' => 'draft', 'post_title' => 'Brisbane']);
        update_post_meta($draft, EventMeta::PARENT_EVENT, (string) $parent);

        $html = $this->render($parent);
        self::assertStringContainsString('Sydney', $html);
        self::assertStringNotContainsString('Brisbane', $html); // draft excluded
        self::assertStringContainsString('data-parent-id="' . $parent . '"', $html);
        self::assertStringContainsString('data-location-id="' . $syd . '"', $html);
        self::assertMatchesRegularExpression('/data-location-panel="' . $syd . '"[^>]*hidden/', $html);
    }
}
