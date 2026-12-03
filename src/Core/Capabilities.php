<?php

declare(strict_types=1);

namespace DpEvents\Core;

defined('ABSPATH') || exit;

final class Capabilities
{
    public const PLURAL = 'dp_events';
    public const SINGULAR = 'dp_event';
    public const VERSION = 2;
    public const VERSION_OPTION = 'dp_events_caps_version';

    /** @return list<string> */
    public static function managingRoles(): array
    {
        return ['administrator', 'editor', 'shop_manager'];
    }

    /** @return list<string> */
    public static function all(): array
    {
        return [
            'edit_dp_events',
            'edit_others_dp_events',
            'edit_published_dp_events',
            'edit_private_dp_events',
            'publish_dp_events',
            'read_private_dp_events',
            'delete_dp_events',
            'delete_others_dp_events',
            'delete_published_dp_events',
            'delete_private_dp_events',
        ];
    }

    public static function grant(): void
    {
        foreach (self::managingRoles() as $roleName) {
            $role = get_role($roleName);
            if (!$role) {
                continue;
            }
            foreach (self::all() as $cap) {
                $role->add_cap($cap);
            }
        }
    }

    /**
     * Re-grant capabilities when the cap set has changed since last grant.
     * Runs cheaply on every load (one autoloaded option read); only writes on a version bump.
     */
    public static function maybeUpgrade(): void
    {
        if ((int) get_option(self::VERSION_OPTION, 0) === self::VERSION) {
            return;
        }
        self::grant();
        update_option(self::VERSION_OPTION, self::VERSION);
    }

    public static function revoke(): void
    {
        foreach (self::managingRoles() as $roleName) {
            $role = get_role($roleName);
            if (!$role) {
                continue;
            }
            foreach (self::all() as $cap) {
                $role->remove_cap($cap);
            }
        }
    }
}
