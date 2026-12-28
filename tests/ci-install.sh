#!/usr/bin/env bash
# Uruchamiaj na jednorazowym runnerze GitHub Actions z Dockerem i WP-CLI.
set -euo pipefail

dist=$(realpath "${1:?Podaj katalog z ZIP-em}")
version=${2:?Podaj wersję wtyczki}
site=$(mktemp -d "${RUNNER_TEMP:?}/wordpress.XXXXXXXX")
container="rebroker-${GITHUB_RUN_ID:?}-${GITHUB_RUN_ATTEMPT:?}"
trap 'docker rm -f "$container" >/dev/null 2>&1 || true' EXIT

# Dane jednorazowe. Do Dockera trafiają nazwy zmiennych, bez wartości w poleceniu.
MYSQL_ROOT_PASSWORD=$(openssl rand -hex 32)
MYSQL_PASSWORD=$(openssl rand -hex 32)
admin_password=$(openssl rand -hex 32)
printf '::add-mask::%s\n' "$MYSQL_ROOT_PASSWORD" "$MYSQL_PASSWORD" "$admin_password"
export MYSQL_ROOT_PASSWORD MYSQL_PASSWORD
docker run --detach --rm --name "$container" --publish 127.0.0.1::3306 \
    --env MYSQL_ROOT_PASSWORD --env MYSQL_PASSWORD --env MYSQL_USER=wordpress \
    --env MYSQL_DATABASE=wordpress mysql:8.4 >/dev/null
unset MYSQL_ROOT_PASSWORD
export -n MYSQL_PASSWORD
port=$(docker port "$container" 3306/tcp | cut -d: -f2)
wp core download --path="$site"
for attempt in {1..45}; do
    if docker exec "$container" mysqladmin ping --host=127.0.0.1 --silent 2>/dev/null; then
        break
    fi
    if [[ "$attempt" == 45 ]]; then
        echo 'Baza testowa nie jest gotowa.' >&2
        exit 1
    fi
    sleep 2
done
wp --path="$site" config create --dbname=wordpress --dbhost="127.0.0.1:$port" \
    --dbuser=wordpress --dbpass="$MYSQL_PASSWORD" --skip-salts
wp --path="$site" core install --url=https://example.invalid --title=Rebroker \
    --admin_user=review --admin_password="$admin_password" \
    --admin_email=review@example.invalid --skip-email
unset MYSQL_PASSWORD admin_password
bash tests/test-install.sh "$site" "$dist" "$version"
if [[ ${3:-} == --install-only ]]; then
    exit 0
fi

# Przypięte narzędzie i punkt startowy testu migracji. Sprawdzaj sumy przed aktywacją PHP.
packages=$(mktemp -d "$RUNNER_TEMP/packages.XXXXXXXX")
curl --fail --silent --show-error --location --retry 3 --proto '=https' \
    https://downloads.wordpress.org/plugin/plugin-check.2.2.0.zip -o "$packages/pcp.zip"
echo "c9d26a644c4be2f7eb6223e837b2b38a9780a7873e7db30f49507412d541243b  $packages/pcp.zip" | sha256sum --check
wp --path="$site" plugin install "$packages/pcp.zip" --activate
bash tests/plugin-check.sh "$site" "$dist/plugin-check.json" "${PCP_MODE:-new}"

# Osobne tabele dla próby migracji bez danych z testów świeżej instalacji.
wp --path="$site" config set table_prefix migration_ --type=variable
wp --path="$site" core install --url=https://example.invalid --title=Rebroker \
    --admin_user=review --admin_password="$(openssl rand -hex 32)" \
    --admin_email=review@example.invalid --skip-email
if [[ ${PCP_MODE:-new} == update ]]; then
    # Po pierwszej publikacji testuj ostatnią stabilną wersję z katalogu.
    curl --fail --silent --show-error --location --retry 3 --proto '=https' \
        https://downloads.wordpress.org/plugin/rebroker.latest-stable.zip -o "$packages/previous.zip"
else
    curl --fail --silent --show-error --location --retry 3 --proto '=https' \
        https://github.com/Afisz-Media/rebroker-wp/releases/download/v2.1.0/rebroker-plugin-2.1.0.zip -o "$packages/previous.zip"
    echo "0d270e0437b28ac7d420d80159329f1e44b7b34dc54edab3fdce78d67ef65a21  $packages/previous.zip" | sha256sum --check
fi
bash tests/test-migration.sh "$site" "$dist" "$version" "$packages/previous.zip"

# Check the last standalone release with the current folder as well as the old one.
if [[ ${PCP_MODE:-new} == new ]]; then
    curl --fail --silent --show-error --location --retry 3 --proto '=https' \
        https://github.com/Afisz-Media/rebroker-wp/releases/download/v2.2.0/rebroker.zip -o "$packages/standalone.zip"
    echo "e23dae9ff724f0d9088b860c00ef0d5bbabb196afffd7172cdd8175b07188ff2  $packages/standalone.zip" | sha256sum --check
    wp --path="$site" config set table_prefix standalone_ --type=variable
    wp --path="$site" core install --url=https://example.invalid --title=Rebroker \
        --admin_user=review --admin_password="$(openssl rand -hex 32)" \
        --admin_email=review@example.invalid --skip-email
    bash tests/test-migration.sh "$site" "$dist" "$version" "$packages/standalone.zip"
fi
