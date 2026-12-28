#!/usr/bin/env bash
set -euo pipefail

# Używaj wyłącznie w świeżej, jednorazowej instalacji WordPressa.
site=${1:?Podaj katalog testowego WordPressa}
dist=${2:?Podaj katalog z gotowymi paczkami}
version=${3:?Podaj oczekiwaną wersję}
archive="$dist/rebroker-plugin.zip"
cmp "$archive" "$dist/rebroker-plugin-$version.zip"
wp --path="$site" plugin install "$archive" --activate
wp --path="$site" plugin is-active rebroker_plugin
wp --path="$site" --skip-plugins=rebroker_plugin eval-file "$(dirname "${BASH_SOURCE[0]}")/check-signed-updates.php"
EXPECTED_VERSION="$version" wp --path="$site" --user=1 eval '
    if (!defined("REBROKER_VERSION") || REBROKER_VERSION !== getenv("EXPECTED_VERSION")
        || plugin_basename(REBROKER_PLUGIN_FILE) !== "rebroker_plugin/rebroker.php"
        || !post_type_exists("agent") || !post_type_exists("oferta")) {
        WP_CLI::error("Wtyczka nie uruchomiła się poprawnie po instalacji ZIP.");
    }
    foreach (["oferta", "agent"] as $type) {
        if (get_post_type_object($type)->show_in_menu !== "rebroker") {
            WP_CLI::error("Brak typu wpisu w menu Rebroker: " . $type);
        }
    }
    ob_start();
    (new Rebroker\Admin\RebrokerPage())->render();
    $html = ob_get_clean();
    if (!str_contains($html, esc_attr(rest_url("rebroker/v1/")))) {
        WP_CLI::error("Brak adresu API w kokpicie Rebroker.");
    }
    foreach (["js/rebroker-page.js", "js/rebroker-delete.js", "css/rebroker-page.css", "images/rebroker-theme.png",
              "images/rebroker-logo.png", "images/sads-house.png", "images/sads-logo.webp"] as $asset) {
        if (!is_readable(REBROKER_PLUGIN_DIR . "assets/" . $asset)) {
            WP_CLI::error("Brak pliku kokpitu w ZIP: " . $asset);
        }
    }
'
wp --path="$site" --user=1 eval-file "$(dirname "${BASH_SOURCE[0]}")/check-admin-fields.php"
wp --path="$site" --user=1 eval-file "$(dirname "${BASH_SOURCE[0]}")/check-api-fields.php"
wp --path="$site" --user=1 eval-file "$(dirname "${BASH_SOURCE[0]}")/check-agent-import.php"
wp --path="$site" --user=1 eval-file "$(dirname "${BASH_SOURCE[0]}")/check-integrator-role.php"
wp --path="$site" --user=1 eval-file "$(dirname "${BASH_SOURCE[0]}")/check-imported-images.php"
wp --path="$site" --user=1 eval-file "$(dirname "${BASH_SOURCE[0]}")/check-image-limits.php"
wp --path="$site" --user=1 eval-file "$(dirname "${BASH_SOURCE[0]}")/check-deletion.php"
