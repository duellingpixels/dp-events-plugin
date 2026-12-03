<?php

declare(strict_types=1);

namespace DpEvents\Blocks;

defined('ABSPATH') || exit;

final class RegistrationBlock
{
    public static function boot(): void
    {
        add_action('init', [self::class, 'register']);
    }

    public static function register(): void
    {
        // block.json points editor/view scripts at /build; render.php stays in source.
        register_block_type(DP_EVENTS_PATH . 'blocks/registration');
    }
}
