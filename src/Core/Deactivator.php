<?php

declare(strict_types=1);

namespace DpEvents\Core;

defined('ABSPATH') || exit;

final class Deactivator
{
    public static function deactivate(): void
    {
        // Keep data + caps; only clear rewrite rules and scheduled actions.
        flush_rewrite_rules();
        if (function_exists('as_unschedule_all_actions')) {
            as_unschedule_all_actions('dp_events_send_reminders');
        }
    }
}
