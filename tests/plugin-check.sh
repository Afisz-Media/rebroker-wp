#!/usr/bin/env bash
# Aktywny ZIP i oficjalny Plugin Check w jednorazowym WordPressie.
set -euo pipefail
site=${1:?Ścieżka do WordPressa}
report=${2:?Ścieżka raportu}
mode=${3:-new}
wp --path="$site" plugin is-active rebroker
wp --path="$site" plugin is-active plugin-check
cli=$(wp --path="$site" plugin path plugin-check --dir)
# Wczytanie CLI przed startem WP włącza również testy w trakcie działania wtyczki.
wp --path="$site" --user=1 --require="$cli/cli.php" plugin check rebroker --mode="$mode" \
    --format=strict-json --fields=file,line,type,code,message > "$report"
# WP-CLI potrafi zakończyć się kodem 0 również po wykryciu błędów.
php -r '
    $raw = trim(file_get_contents($argv[1]));
    if ($raw === "Success: Checks complete. No errors found.") {
        file_put_contents($argv[1], "[]\n");
        $raw = "[]";
    }
    $results = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($results) || array_values($results) !== $results) {
        throw new RuntimeException("Niepoprawny raport Plugin Check");
    }
    $errors = 0;
    foreach ($results as $item) {
        if (!isset($item["type"], $item["code"], $item["file"], $item["message"])) {
            throw new RuntimeException("Niepełny wynik Plugin Check");
        }
        printf("%s %s:%d %s %s\n", $item["type"], $item["file"], $item["line"] ?? 0, $item["code"], $item["message"]);
        $errors += (int) ($item["type"] !== "WARNING");
    }
    printf("Plugin Check — błędy %d, ostrzeżenia %d\n", $errors, count($results) - $errors);
    exit($errors > 0 ? 1 : 0);
' "$report"
