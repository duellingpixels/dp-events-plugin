<?php

declare(strict_types=1);

/**
 * Plugin Name: DP Events
 * Plugin URI: https://github.com/duellingpixels/dp-events-plugin
 * Description: Create multi-session events, take registrations through a block, manage registrations, and send confirmation emails with calendar invites. Works with the optional DP Email Newsletter plugin.
 * Version: 1.4.2
 * Requires at least: 6.5
 * Requires PHP: 8.2
 * Author: Duelling Pixels
 * Author URI: https://duellingpixels.com
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: dp-events
 * Domain Path: /languages
 */

defined('ABSPATH') || exit;

define('DP_EVENTS_VERSION', '1.4.2');
define('DP_EVENTS_FILE', __FILE__);
define('DP_EVENTS_PATH', plugin_dir_path(__FILE__));
define('DP_EVENTS_URL', plugin_dir_url(__FILE__));
define('DP_EVENTS_BASENAME', plugin_basename(__FILE__));

if (file_exists(DP_EVENTS_PATH . 'vendor/autoload.php')) {
    require_once DP_EVENTS_PATH . 'vendor/autoload.php';
}

// Fallback PSR-4 autoloader if a Composer dump is absent.
spl_autoload_register(static function (string $class): void {
    $prefix = 'DpEvents\\';
    if (strncmp($prefix, $class, strlen($prefix)) !== 0) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = DP_EVENTS_PATH . 'src/' . str_replace('\\', '/', $relative) . '.php';
    if (file_exists($file)) {
        require $file;
    }
});

register_activation_hook(__FILE__, [\DpEvents\Core\Activator::class, 'activate']);
register_deactivation_hook(__FILE__, [\DpEvents\Core\Deactivator::class, 'deactivate']);

add_action('plugins_loaded', static function (): void {
    (new \DpEvents\Core\Plugin())->run();
}, 20); // priority 20: after dp-email-newsletter (loads at default 10).
