<?php

declare(strict_types=1);

/**
 * Uninstall handler for DP Events.
 *
 * Intentionally a no-op: when the plugin is deleted we PRESERVE all data —
 * the custom tables (sessions, registrations, registration meta, capacity),
 * the `dp_events_db_version` option, and the granted capabilities all remain.
 *
 * Rationale: registrations are business records. A reinstall should pick up
 * exactly where it left off, and an accidental delete must never destroy
 * attendee data. Removal of this data, if ever wanted, should be a deliberate,
 * separate action — not a side effect of uninstalling.
 *
 * If a future release adds an opt-in "remove data on uninstall" setting, this
 * file is where that cleanup would be gated.
 */

defined('WP_UNINSTALL_PLUGIN') || exit;

// No data removal by design. See the docblock above.
