<?php

declare(strict_types=1);

namespace DpEvents\Tests\Unit\Core;

use DpEvents\Core\Capabilities;
use PHPUnit\Framework\TestCase;

final class CapabilitiesTest extends TestCase
{
    public function test_roles_that_manage_events(): void
    {
        self::assertSame(
            ['administrator', 'editor', 'shop_manager'],
            Capabilities::managingRoles()
        );
    }

    public function test_capability_list_covers_crud(): void
    {
        $caps = Capabilities::all();
        foreach (['edit_dp_events', 'edit_others_dp_events', 'publish_dp_events', 'delete_dp_events'] as $cap) {
            self::assertContains($cap, $caps);
        }
    }
}
