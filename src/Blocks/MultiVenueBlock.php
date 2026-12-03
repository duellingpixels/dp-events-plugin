<?php
declare(strict_types=1);

namespace DpEvents\Blocks;

defined('ABSPATH') || exit;

final class MultiVenueBlock
{
    public static function boot(): void
    {
        add_action('init', [self::class, 'register']);
    }

    public static function register(): void
    {
        register_block_type(DP_EVENTS_PATH . 'blocks/multivenue');
    }
}
