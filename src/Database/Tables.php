<?php

declare(strict_types=1);

namespace DpEvents\Database;

defined('ABSPATH') || exit;

final class Tables
{
    public static function sessions(string $prefix): string
    {
        return $prefix . 'dp_event_sessions';
    }

    public static function registrations(string $prefix): string
    {
        return $prefix . 'dp_event_registrations';
    }

    public static function registrationMeta(string $prefix): string
    {
        return $prefix . 'dp_event_registration_meta';
    }

    public static function capacity(string $prefix): string
    {
        return $prefix . 'dp_event_capacity';
    }
}
