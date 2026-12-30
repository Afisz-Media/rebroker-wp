#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")"
for tool in php composer zip unzip; do
    command -v "$tool" >/dev/null || { echo "Brakuje narzędzia $tool" >&2; exit 1; }
done

if (( $# )); then
    echo "Użycie: bash build-plugin.sh" >&2
    exit 1
fi

version=$(awk '/^ \* Version:/ {print $3}' rebroker.php | tr -d '\r')
if [[ ! $version =~ ^(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)$ ]]; then
    echo "Niepoprawna wersja w rebroker.php" >&2
    exit 1
fi
grep -Fq "define('REBROKER_VERSION', '$version');" rebroker.php
grep -Fqx "Stable tag: $version" <(tr -d '\r' < readme.txt)
grep -Fqx "= $version =" <(tr -d '\r' < readme.txt)
php -r '
    $composer = json_decode(file_get_contents("composer.json"), true, 512, JSON_THROW_ON_ERROR);
    if (!preg_match("/^ \* Requires PHP: +([0-9]+\.[0-9]+)\s*$/m", file_get_contents("rebroker.php"), $php)
        || ($composer["require"]["php"] ?? "") !== ">=" . $php[1]
        || !in_array("Requires PHP: " . $php[1], file("readme.txt", FILE_IGNORE_NEW_LINES), true)) {
        fwrite(STDERR, "Wymagania PHP w rebroker.php, composer.json i readme.txt muszą być zgodne.\n");
        exit(1);
    }
    if (version_compare(PHP_VERSION, $php[1], "<")) {
        fwrite(STDERR, "Budowa paczki wymaga PHP " . $php[1] . " lub nowszego.\n");
        exit(1);
    }
'
archive="rebroker.zip"
stage=$(mktemp -d)
trap 'rm -rf -- "$stage"' EXIT
plugin="$stage/rebroker"
mkdir "$plugin"
files=(
    rebroker.php index.php readme.txt LICENSE
    languages/rebroker-pl_PL.po languages/rebroker-pl_PL.mo
    assets/css/admin.css assets/css/rebroker-page.css
    includes/Admin/OfferGallery.php assets/css/offer-gallery.css assets/js/offer-gallery.js
    assets/css/views.css templates/{offers,offer,agents,agent}.html templates/site.php
    includes/Views/{Templates,Renderer,Frontend,Filters}.php includes/Admin/ViewsPage.php
    assets/images/rebroker-icon.png
    assets/js/rebroker-page.js assets/js/rebroker-delete.js assets/js/agent-notice.js
    includes/Plugin.php includes/Capabilities.php includes/ImportedImages.php includes/functions.php
    includes/Admin/{RebrokerPage,Activation,CrmInquiry,DeletionSettings,DeletionActions}.php
    includes/API/{Base,Agents,Offers,Media}Controller.php
    includes/PostTypes/{Agent,Offer}PostType.php includes/PostTypes/SavesMetaFields.php
    includes/PostTypes/Config/{Agent,Offer}MetaFields.php
    includes/PostTypes/Renderer/{MetaBoxRenderer,MetaColumn}.php
    includes/PostTypes/Sanitizer/MetaFieldSanitizer.php
)
for file in "${files[@]}" composer.json composer.lock; do
    if [[ ! -f "$file" || -L "$file" ]]; then
        echo "Brak pliku lub dowiązanie symboliczne $file" >&2
        exit 1
    fi
    mkdir -p "$plugin/$(dirname "$file")"
    cp "$file" "$plugin/$file"
done
(
    cd "$plugin"
    export COMPOSER_ROOT_VERSION="$version"
    composer install --no-dev --no-plugins --no-scripts --no-interaction --prefer-dist --optimize-autoloader
    php -r '
        $info = require "vendor/composer/installed.php";
        if ($info["root"]["dev"] || $info["root"]["reference"] !== null) {
            throw new RuntimeException("Niedozwolone metadane Composera");
        }
        require "vendor/autoload.php";
        if (!class_exists(Rebroker\Plugin::class) || !function_exists("register_extended_post_type")) {
            throw new RuntimeException("Brak klas w paczce");
        }
    '
    for file in "${files[@]}"; do
        if [[ $file == *.php ]]; then php -l "$file" > /dev/null; fi
    done
    cd "$stage"
    export TZ=UTC LC_ALL=C
    find rebroker -type f -exec chmod 0644 {} + -exec touch -t 200001010000 {} +
    find rebroker -type f -print | sort | zip -q -X "$archive" -@ -x '*/composer.lock'
    unzip -tq "$archive"
    unzip -Z1 "$archive" > manifest.txt
    if grep -Ei '(^|/)(\.[^/]+|tests|wp-content|node_modules)(/|$)|\.(log|zip|sql|key|pem)$|/auth\.json$' manifest.txt; then
        echo "W paczce są niedozwolone pliki" >&2
        exit 1
    fi
)

output="dist/wordpress-org"
mkdir -p "$output"
mv "$stage/$archive" "$output/"
echo "Gotowa paczka $output/$archive"
