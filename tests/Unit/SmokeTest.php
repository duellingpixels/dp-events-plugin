<?php

declare(strict_types=1);

namespace DpEvents\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Proves the unit suite (Brain Monkey style, no WordPress) runs.
 */
final class SmokeTest extends TestCase
{
    public function test_autoloader_and_phpunit_work(): void
    {
        self::assertTrue(class_exists(\DpEvents\Core\Plugin::class));
    }
}
