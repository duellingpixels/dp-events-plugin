<?php

declare(strict_types=1);

namespace DpEvents\Registration;

defined('ABSPATH') || exit;

enum Status: string
{
    case Confirmed = 'confirmed';
    case Waitlisted = 'waitlisted';
    case Cancelled = 'cancelled';

    public function isActive(): bool
    {
        return $this === self::Confirmed || $this === self::Waitlisted;
    }
}
