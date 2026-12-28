#!/usr/bin/env bash
# Uruchamiaj na jednorazowym runnerze GitHub Actions z Dockerem i WP-CLI.
set -euo pipefail

dist=${1:?Podaj katalog z ZIP-em}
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
