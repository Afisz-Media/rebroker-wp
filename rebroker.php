<?php
/**
 * Plugin Name:     Rebroker
 * Plugin URI:      https://rebroker.pl/
 * Description:     Publish property listings with photos, floor plans and agent profiles. Ready-made layouts are free. Paid CRM imports are optional.
 * Author:          Afisz Media
 * Author URI:      https://afiszmedia.pl
 * Text Domain:     rebroker
 * Domain Path:     /languages
 * Version:         2.6.0
 * Requires PHP:    8.0
 * Requires at least: 6.0
 * License:         GPL v2 or later
 * License URI:     https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package         Rebroker
 */
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

// A manual upload or a PHP downgrade can bypass WordPress's compatibility check.
$rebrokerPhpTooOld = PHP_VERSION_ID < 80000;
if ($rebrokerPhpTooOld || defined('REBROKER_PLUGIN_FILE') || !is_readable(__DIR__ . '/vendor/autoload.php')) {
    $rebrokerNotice = static function () use ($rebrokerPhpTooOld): string {
        if ($rebrokerPhpTooOld) {
            return '<p>' . esc_html__('Rebroker requires PHP 8.0 or later. Change the PHP version in your hosting panel to activate the plugin.', 'rebroker') . '</p>';
        }

        if (defined('REBROKER_PLUGIN_FILE')) {
            return '<p>' . esc_html__('Another copy of Rebroker is active. Deactivate it before activating this version.', 'rebroker') . '</p>';
        }

        return '<p>' . esc_html__('Required Rebroker libraries are missing. Install the complete rebroker.zip package or run composer install --no-dev in the source directory.', 'rebroker') . '</p>';
    };
    if (defined('WP_SANDBOX_SCRAPING') && WP_SANDBOX_SCRAPING) {
        $title = __('Rebroker could not be activated', 'rebroker');
        wp_die('<h1>' . esc_html($title) . '</h1>' . wp_kses_post($rebrokerNotice()), esc_html($title), [
            'response' => 400,
            'link_url' => esc_url(self_admin_url('plugins.php')),
            'link_text' => esc_html__('Return to the plugins list', 'rebroker'),
        ]);
    }
    add_action('all_admin_notices', static function () use ($rebrokerNotice): void {
        if (current_user_can('activate_plugins')) {
            echo '<div class="notice notice-error">' . wp_kses_post($rebrokerNotice()) . '</div>';
        }
    });
    unset($rebrokerNotice, $rebrokerPhpTooOld);
    return;
}
unset($rebrokerPhpTooOld);

define('REBROKER_VERSION', '2.6.0');
define('REBROKER_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('REBROKER_PLUGIN_URL', plugin_dir_url(__FILE__));
define('REBROKER_PLUGIN_FILE', __FILE__);

require_once REBROKER_PLUGIN_DIR . 'vendor/autoload.php';
require_once REBROKER_PLUGIN_DIR . 'includes/functions.php';

(new Rebroker\Plugin())->boot();
