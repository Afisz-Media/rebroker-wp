#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")"
for tool in php composer zip unzip; do
    command -v "$tool" >/dev/null || { echo "Brakuje narzędzia $tool" >&2; exit 1; }
done

# Domyślnie paczka nie kontaktuje się z GitHubem. Tylko wydanie publiczne wskazuje repozytorium.
repository=""
if [[ $# -ne 0 ]]; then
    if [[ $# -ne 2 || $1 != --public-repo || ! $2 =~ ^[A-Za-z0-9-]+/[A-Za-z0-9_-]+$ ]]; then
        echo "Użycie: bash build-plugin.sh [--public-repo właściciel/repozytorium]" >&2
        exit 1
    fi
    repository="https://github.com/$2"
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
archive="rebroker-plugin-$version.zip"
stage=$(mktemp -d)
trap 'rm -rf -- "$stage"' EXIT
# Zachowujemy ścieżkę wtyczki z dotychczasowych instalacji WordPressa.
plugin="$stage/rebroker_plugin"
mkdir "$plugin"
files=(
    rebroker.php index.php readme.txt LICENSE
    assets/css/admin.css assets/css/rebroker-page.css
    assets/js/rebroker-page.js assets/js/rebroker-delete.js
    assets/images/rebroker-{logo,theme}.png assets/images/sads-{logo.webp,house.png}
    includes/Plugin.php includes/Capabilities.php includes/ImportedImages.php includes/functions.php
    includes/Admin/{RebrokerPage,DeletionSettings,DeletionActions}.php
    includes/Updates/{GitHubUpdates.php,SignedRelease.php,release.pub}
    includes/API/{Base,Agents,Offers,Media}Controller.php
    includes/PostTypes/{Agent,Offer}PostType.php includes/PostTypes/SavesMetaFields.php
    includes/PostTypes/Config/{Agent,Offer}MetaFields.php
    includes/PostTypes/Renderer/MetaBoxRenderer.php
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
if [[ -n "$repository" ]]; then
    sed -i "s|^ \* Update URI:.*| * Update URI:      $repository|" "$plugin/rebroker.php"
    grep -Fxq " * Update URI:      $repository" "$plugin/rebroker.php"
fi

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
        if (!class_exists(Rebroker\Updates\GitHubUpdates::class) || !function_exists("register_extended_post_type")) {
            throw new RuntimeException("Brak klas w paczce");
        }
    '
    for file in "${files[@]}"; do
        if [[ $file == *.php ]]; then php -l "$file" > /dev/null; fi
    done
    cd "$stage"
    if [[ -n "$repository" ]]; then
        # A local signing machine and Actions must produce identical ZIP bytes.
        export TZ=UTC LC_ALL=C
        find rebroker_plugin -type f -exec chmod 0644 {} + -exec touch -t 200001010000 {} +
        find rebroker_plugin -type f -print | sort | zip -q -X -0 "$archive" -@ -x '*/composer.lock' 'rebroker_plugin/composer.json'
    else
        zip -q -X -r "$archive" rebroker_plugin/ -x '*/composer.lock' 'rebroker_plugin/composer.json'
    fi
    unzip -tq "$archive"
    unzip -Z1 "$archive" > manifest.txt
    if grep -Ei '(^|/)(\.[^/]+|tests|wp-content|node_modules)(/|$)|\.(log|zip|sql|key|pem)$|/auth\.json$' manifest.txt; then
        echo "W paczce są niedozwolone pliki" >&2
        exit 1
    fi
)

# Wydania prywatne i publiczne trafiają do osobnych katalogów.
output="dist/local"
if [[ -n "$repository" ]]; then
    output="dist/public"
    php -r '
        [, $repo, $version, $archive] = $argv;
        $header = file_get_contents("rebroker.php");
        if (!preg_match("/Requires at least: +([0-9.]+)/", $header, $wp)
            || !preg_match("/Requires PHP: +([0-9.]+)/", $header, $php)) {
            throw new RuntimeException("Brak wymagań w nagłówku wtyczki");
        }
        $readme = str_replace("\r", "", file_get_contents("readme.txt"));
        $notes = explode("\n= ", explode("= $version =\n", $readme, 2)[1], 2)[0];
        $manifest = json_encode([
            "repository" => $repo, "version" => $version, "requires" => $wp[1],
            "requires_php" => $php[1], "sha256" => hash_file("sha256", $archive),
            "changelog" => trim($notes),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if (!trim($notes) || strlen($manifest) > 65536) {
            throw new RuntimeException("Sprawdź treść changelogu");
        }
        echo $manifest;
    ' "$repository" "$version" "$stage/$archive" > "$stage/rebroker-manifest.json"
    mkdir -p "$output"
    mv "$stage/rebroker-manifest.json" "$output/"
fi
mkdir -p "$output"
mv "$stage/$archive" "$output/"
# Stały link do pobrania i przypisana do wersji paczka aktualizatora mają tę samą sumę SHA-256.
cp "$output/$archive" "$output/rebroker-plugin.zip"
echo "Gotowe paczki $output/$archive i $output/rebroker-plugin.zip"
