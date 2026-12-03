<?php

declare(strict_types=1);

namespace DpEvents\Tests\Unit\Registration;

use DpEvents\Registration\Status;
use PHPUnit\Framework\TestCase;

final class StatusTest extends TestCase
{
    public function test_values_are_stable_strings(): void
    {
        self::assertSame('confirmed', Status::Confirmed->value);
        self::assertSame('waitlisted', Status::Waitlisted->value);
        self::assertSame('cancelled', Status::Cancelled->value);
    }

    public function test_is_active_only_for_confirmed_and_waitlisted(): void
    {
        self::assertTrue(Status::Confirmed->isActive());
        self::assertTrue(Status::Waitlisted->isActive());
        self::assertFalse(Status::Cancelled->isActive());
    }
}
