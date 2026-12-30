#!/usr/bin/env bash
set -euo pipefail

# Używaj wyłącznie w świeżej, jednorazowej instalacji WordPressa.
site=${1:?Podaj katalog testowego WordPressa}
dist=${2:?Podaj katalog z gotowymi paczkami}
version=${3:?Podaj oczekiwaną wersję}
archive="$dist/rebroker.zip"
REBROKER_TEST_IMAGE=$(realpath "$(dirname "${BASH_SOURCE[0]}")/../assets/images/rebroker-logo.png")
export REBROKER_TEST_IMAGE
wp --path="$site" rewrite structure '/%postname%/'
wp --path="$site" plugin install "$archive" --activate
wp --path="$site" plugin is-active rebroker
EXPECTED_VERSION="$version" wp --path="$site" --user=1 eval '
    if (getenv("EXPECTED_PHP") && PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION !== getenv("EXPECTED_PHP")) {
        WP_CLI::error("WP-CLI używa innej wersji PHP niż zaplanowana.");
    }
    if (!defined("REBROKER_VERSION") || REBROKER_VERSION !== getenv("EXPECTED_VERSION")
        || plugin_basename(REBROKER_PLUGIN_FILE) !== "rebroker/rebroker.php"
        || get_file_data(REBROKER_PLUGIN_FILE, ["uri" => "Update URI"])["uri"] !== ""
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
    if (!str_contains($html, "id=\"rb-connection\"") || !str_contains($html, "id=\"rb-import\"")) {
        WP_CLI::error("Brak sekcji połączenia lub importu CRM w kokpicie Rebroker.");
    }
    foreach (["js/rebroker-page.js", "js/rebroker-delete.js", "css/rebroker-page.css", "css/admin.css"] as $asset) {
        if (!is_readable(REBROKER_PLUGIN_DIR . "assets/" . $asset)) {
            WP_CLI::error("Brak pliku kokpitu w ZIP: " . $asset);
        }
    }
'
root=$(realpath "$(dirname "${BASH_SOURCE[0]}")/..")
wp --path="$site" --user=1 eval-file "$root/tests/check-views.php"
wp --path="$site" --user=1 eval-file "$root/tests/check-archives.php"
wp --path="$site" rewrite structure '/index.php/%postname%/'
wp --path="$site" --user=1 eval-file "$root/tests/check-archives.php"
wp --path="$site" rewrite structure '/%postname%/'
catalog=$(mktemp -d)
trap 'rm -rf -- "$catalog"' EXIT
wp i18n make-pot "$root" "$catalog/rebroker.pot" --include="includes,assets/js,rebroker.php" \
    --domain=rebroker --slug=rebroker --no-location
wp --path="$site" --user=1 eval-file "$root/tests/check-localization.php" "$catalog/rebroker.pot" "$root/docs"
wp --path="$site" --user=1 eval-file "$root/tests/check-crm-inquiry.php"
wp --path="$site" --user=1 eval-file "$(dirname "${BASH_SOURCE[0]}")/check-admin-fields.php"
wp --path="$site" --user=1 eval-file "$(dirname "${BASH_SOURCE[0]}")/check-api-fields.php"
wp --path="$site" --user=1 eval-file "$(dirname "${BASH_SOURCE[0]}")/check-agent-import.php"
wp --path="$site" --user=1 eval-file "$(dirname "${BASH_SOURCE[0]}")/check-integrator-role.php"
wp --path="$site" --user=1 eval-file "$root/tests/check-v1-sync.php"
wp --path="$site" --user=1 eval-file "$(dirname "${BASH_SOURCE[0]}")/check-imported-images.php"
wp --path="$site" --user=1 eval-file "$root/tests/check-offer-gallery.php"
wp --path="$site" --user=1 eval-file "$(dirname "${BASH_SOURCE[0]}")/check-image-limits.php"
wp --path="$site" --user=1 eval-file "$(dirname "${BASH_SOURCE[0]}")/check-deletion.php"
wp --path="$site" --user=1 eval-file "$root/tests/check-activation.php"
