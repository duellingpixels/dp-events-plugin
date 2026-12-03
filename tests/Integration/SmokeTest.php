<?php

declare(strict_types=1);

namespace DpEvents\Tests\Integration;

use WP_UnitTestCase;

/**
 * Proves the integration harness boots WordPress and loads the plugin.
 */
final class SmokeTest extends WP_UnitTestCase
{
    public function test_wordpress_is_loaded(): void
    {
        self::assertTrue(defined('ABSPATH'));
        self::assertTrue(function_exists('wp_insert_post'));
    }

    public function test_plugin_constants_defined(): void
    {
        self::assertTrue(defined('DP_EVENTS_VERSION'));
        // Assert a well-formed semver rather than a hard-coded number, so version
        // bumps don't break the smoke test (the cause of the previous 0.1.0→0.1.2 drift).
        self::assertIsString(DP_EVENTS_VERSION);
        self::assertMatchesRegularExpression('/^\d+\.\d+\.\d+/', DP_EVENTS_VERSION);
    }

    public function test_can_create_a_post(): void
    {
        $id = self::factory()->post->create(['post_title' => 'Harness check']);
        self::assertGreaterThan(0, $id);
        self::assertSame('Harness check', get_post($id)->post_title);
    }
}
