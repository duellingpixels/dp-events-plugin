<?php

declare(strict_types=1);

namespace DpEvents\Tests\Integration\Core;

use DpEvents\Core\Capabilities;
use WP_UnitTestCase;

final class CapabilitiesTest extends WP_UnitTestCase
{
    protected function tearDown(): void
    {
        // Restore role/option state so we don't leak caps into other tests.
        Capabilities::revoke();
        delete_option(Capabilities::VERSION_OPTION);
        parent::tearDown();
    }

    public function test_grant_allows_editing_a_published_event(): void
    {
        Capabilities::grant();

        $adminId = self::factory()->user->create(['role' => 'administrator']);
        wp_set_current_user($adminId);
        $eventId = self::factory()->post->create([
            'post_type' => 'dp_event',
            'post_status' => 'publish',
            'post_author' => $adminId,
        ]);

        self::assertTrue(
            current_user_can('edit_post', $eventId),
            'Admin must be able to edit a PUBLISHED event after caps are granted.'
        );
        self::assertTrue(current_user_can('delete_post', $eventId));
    }

    public function test_grant_gives_managing_roles_the_published_primitives(): void
    {
        Capabilities::grant();

        $role = get_role('editor');
        self::assertNotNull($role);
        foreach ([
            'edit_published_dp_events',
            'edit_private_dp_events',
            'delete_published_dp_events',
            'delete_others_dp_events',
            'delete_private_dp_events',
        ] as $cap) {
            self::assertTrue($role->has_cap($cap), "editor role must have {$cap}");
        }
    }

    public function test_maybe_upgrade_regrants_when_version_changed(): void
    {
        // Simulate an old install: caps stripped, stale version.
        Capabilities::revoke();
        update_option(Capabilities::VERSION_OPTION, 0);
        self::assertFalse(get_role('editor')->has_cap('edit_published_dp_events'));

        Capabilities::maybeUpgrade();

        self::assertTrue(get_role('editor')->has_cap('edit_published_dp_events'));
        self::assertSame(Capabilities::VERSION, (int) get_option(Capabilities::VERSION_OPTION));
    }

    public function test_maybe_upgrade_is_noop_when_version_current(): void
    {
        update_option(Capabilities::VERSION_OPTION, Capabilities::VERSION);
        Capabilities::revoke(); // caps removed but version says current
        Capabilities::maybeUpgrade();
        // Because version is current, it must NOT re-grant:
        self::assertFalse(get_role('editor')->has_cap('edit_published_dp_events'));
    }
}
