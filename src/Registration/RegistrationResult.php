<?php

declare(strict_types=1);

namespace DpEvents\Registration;

defined('ABSPATH') || exit;

final class RegistrationResult
{
    public const OUTCOME_CONFIRMED = 'confirmed';
    public const OUTCOME_WAITLISTED = 'waitlisted';
    public const OUTCOME_ALREADY = 'already_registered';
    public const OUTCOME_FULL = 'full';

    public function __construct(
        public readonly string $outcome,
        public readonly int $registrationId,
        public readonly ?int $waitlistPosition = null,
    ) {
    }
}
