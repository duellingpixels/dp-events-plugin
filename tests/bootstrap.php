<?php

declare(strict_types=1);

/**
 * PHPUnit bootstrap.
 *
 * Two modes:
 *  - Unit suite (Brain Monkey): WordPress is NOT loaded. Run anywhere.
 *  - Integration suite: WordPress test library is loaded. Requires DP_INTEGRATION=1
 *    and WP_TESTS_DIR (both provided inside wp-env's tests-cli container).
 */

require_once dirname(__DIR__) . '/vendor/autoload.php';

$dp_load_wp = getenv('DP_INTEGRATION') === '1';
$dp_tests_dir = getenv('WP_TESTS_DIR');

if ($dp_load_wp && is_string($dp_tests_dir) && file_exists($dp_tests_dir . '/includes/functions.php')) {
    require_once $dp_tests_dir . '/includes/functions.php';

    tests_add_filter('muplugins_loaded', static function (): void {
        require dirname(__DIR__) . '/dp-events.php';
    });

    require $dp_tests_dir . '/includes/bootstrap.php';

    // The plugin's activation hook does not fire under the PHPUnit harness, so
    // create its custom tables once here, after WordPress is fully loaded. This
    // mirrors wp-env activating the plugin, and is idempotent (dbDelta).
    \DpEvents\Database\Schema::install();
} else {
    // Unit mode: WordPress is not loaded. Define the minimal constants the source
    // files reference at load time so their `defined('ABSPATH') || exit;` guards
    // pass (otherwise referencing any class would `exit;` mid-test). Runtime WP
    // functions are mocked per-test with Brain Monkey.
    defined('ABSPATH') || define('ABSPATH', dirname(__DIR__) . '/');
    defined('DP_EVENTS_VERSION') || define('DP_EVENTS_VERSION', '0.0.0-test');
    defined('DP_EVENTS_FILE') || define('DP_EVENTS_FILE', dirname(__DIR__) . '/dp-events.php');
    defined('DP_EVENTS_PATH') || define('DP_EVENTS_PATH', dirname(__DIR__) . '/');
    defined('DP_EVENTS_URL') || define('DP_EVENTS_URL', 'http://example.test/wp-content/plugins/dp-events/');
    defined('DP_EVENTS_BASENAME') || define('DP_EVENTS_BASENAME', 'dp-events/dp-events.php');
}
