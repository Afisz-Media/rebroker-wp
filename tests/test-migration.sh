#!/usr/bin/env bash
set -euo pipefail

site=${1:?Katalog jednorazowego WordPressa}
dist=${2:?Katalog paczki}
export EXPECTED_VERSION=${3:?Wersja docelowa}
previous=${4:?Poprzednia paczka ZIP}
tests=$(dirname "${BASH_SOURCE[0]}")
export REBROKER_TEST_IMAGE="$tests/../assets/images/rebroker-logo.png"
wp --path="$site" rewrite structure '/%postname%/'
wp --path="$site" plugin install "$previous" --force --activate
wp --path="$site" --user=1 eval-file "$tests/check-migration.php" before
if wp --path="$site" plugin is-active rebroker_plugin; then
    # Stara i nowa ścieżka wtyczki. Nigdy nie aktywuj dwóch kopii jednocześnie.
    wp --path="$site" plugin deactivate rebroker_plugin
    wp --path="$site" plugin install "$dist/rebroker.zip" --force --activate
else
    wp --path="$site" plugin is-active rebroker
    wp --path="$site" plugin install "$dist/rebroker.zip" --force --activate
fi
wp --path="$site" plugin is-active rebroker
wp --path="$site" --user=1 eval-file "$tests/check-migration.php" after
