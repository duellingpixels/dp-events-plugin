<?php

declare(strict_types=1);

namespace DpEvents\Core;

use DpEvents\Database\Schema;
use DpEvents\PostType\EventPostType;

defined('ABSPATH') || exit;

final class Activator
{
    public static function activate(): void
    {
        Schema::install();
        EventPostType::register(); // so rewrite rules exist before flush
        Capabilities::grant();
        update_option(Capabilities::VERSION_OPTION, Capabilities::VERSION);
        flush_rewrite_rules();
    }
}
