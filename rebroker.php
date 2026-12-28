<?php
/**
 * Plugin Name:     Rebroker – oferty nieruchomości i agenci
 * Update URI:      https://rebroker.pl/wordpress/rebroker-plugin/
 * Plugin URI:      https://rebroker.pl
 * Description:     Wtyczka integrująca WordPress z systemem Rebroker do zarządzania ofertami i agentami nieruchomości.
 * Author:          Afisz Media
 * Author URI:      https://afiszmedia.pl
 * Text Domain:     rebroker
 * Domain Path:     /languages
 * Version:         2.1.0
 * Requires PHP:    8.4
 * Requires at least: 6.0
 * License:         GPL v2 or later
 * License URI:     https://www.gnu.org/licenses/gpl-2.0.html
 * Tags:            real estate, nieruchomości, offers, agents, api integration
 *
 * @package         Rebroker
 */
declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

// A manual upload or a PHP downgrade can bypass WordPress's compatibility check.
$rebrokerPhpTooOld = PHP_VERSION_ID < 80400;
if ($rebrokerPhpTooOld || defined('REBROKER_PLUGIN_FILE') || !is_readable(__DIR__ . '/vendor/autoload.php')) {
    $rebrokerNotice = static function () use ($rebrokerPhpTooOld): string {
        if ($rebrokerPhpTooOld) {
            return '<p>' . esc_html__('Rebroker wymaga PHP 8.4 lub nowszego. Zmień wersję PHP w panelu hostingu, aby uruchomić wtyczkę.', 'rebroker') . '</p>';
        }

        if (defined('REBROKER_PLUGIN_FILE')) {
            return '<p>' . esc_html__('Inna kopia Rebroker jest już aktywna. Wyłącz ją przed włączeniem tej wersji.', 'rebroker') . '</p>';
        }

        $download = 'https://github.com/Afisz-Media/rebroker-wp/releases/latest/download/rebroker-plugin.zip';
        return '<p>' . esc_html__('W tej paczce brakuje plików potrzebnych do działania Rebroker. Tak się dzieje m.in. po wybraniu „Code → Download ZIP” na GitHubie.', 'rebroker') . '</p>'
            . '<p><a class="button button-primary" rel="noreferrer" href="' . esc_url($download) . '">'
            . esc_html__('Pobierz paczkę instalacyjną Rebroker (.zip)', 'rebroker') . '</a></p>'
            . '<p>' . esc_html__('Wgraj pobrany plik rebroker-plugin.zip przez Wtyczki → Dodaj wtyczkę → Wyślij wtyczkę na serwer.', 'rebroker') . '</p>';
    };
    if (defined('WP_SANDBOX_SCRAPING') && WP_SANDBOX_SCRAPING) {
        $title = __('Nie udało się włączyć wtyczki Rebroker', 'rebroker');
        wp_die('<h1>' . esc_html($title) . '</h1>' . wp_kses_post($rebrokerNotice()), esc_html($title), [
            'response' => 400,
            'link_url' => esc_url(self_admin_url('plugins.php')),
            'link_text' => esc_html__('Wróć do listy wtyczek', 'rebroker'),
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

define('REBROKER_VERSION', '2.1.0');
define('REBROKER_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('REBROKER_PLUGIN_URL', plugin_dir_url(__FILE__));
define('REBROKER_PLUGIN_FILE', __FILE__);

require_once REBROKER_PLUGIN_DIR . 'vendor/autoload.php';
require_once REBROKER_PLUGIN_DIR . 'includes/functions.php';

$plugin = new Rebroker\Plugin();
$plugin->boot();
