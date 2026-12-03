<?php

declare(strict_types=1);

namespace DpEvents\Tests\Unit\Registration;

use DpEvents\Registration\RegistrationResult;
use PHPUnit\Framework\TestCase;

final class OutcomeFullTest extends TestCase
{
    public function test_full_outcome_constant_and_construction(): void
    {
        self::assertSame('full', RegistrationResult::OUTCOME_FULL);
        $r = new RegistrationResult(RegistrationResult::OUTCOME_FULL, 0);
        self::assertSame('full', $r->outcome);
        self::assertSame(0, $r->registrationId);
    }
}
