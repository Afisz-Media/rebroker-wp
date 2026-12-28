#!/usr/bin/env bash
set -euo pipefail

# Testuj tylko kopie plików. Klucz testowy istnieje wyłącznie w pamięci PHP.
cd "$(dirname "${BASH_SOURCE[0]}")/.."
stage=$(mktemp -d)
trap 'rm -rf -- "$stage"' EXIT
git -c core.autocrlf=false -c core.eol=lf archive HEAD | tar -xf - -C "$stage"
cd "$stage"
repo=Afisz-Media/rebroker-wp
tag="v$(awk '/^ \* Version:/ {print $3}' rebroker.php)"
test -s includes/Updates/release.pub
php -r '
    $key = base64_decode(trim(file_get_contents("includes/Updates/release.pub")), true);
    if (!$key || strlen($key) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) exit(1);
    $pair = sodium_crypto_sign_keypair();
    file_put_contents("includes/Updates/release.pub", base64_encode(sodium_crypto_sign_publickey($pair)).PHP_EOL);
    passthru("bash build-plugin.sh --public-repo Afisz-Media/rebroker-wp >&2", $status);
    if ($status !== 0) exit(1);
    $manifest = file_get_contents("dist/public/rebroker-manifest.json");
    echo base64_encode(sodium_crypto_sign_detached($manifest, sodium_crypto_sign_secretkey($pair)));
' > test.sig

# Ponownie zbuduj paczkę i zweryfikuj podpis pierwszej kopii.
mv dist first
bash build-plugin.sh --public-repo "$repo"
cmp first/public/rebroker-plugin.zip dist/public/rebroker-plugin.zip
php tools/sign-update.php verify "$repo" "$tag" < test.sig
test -s dist/public/rebroker-update.json

if php tools/sign-update.php verify "$repo" "$tag" < /dev/null 2> error.log; then
    echo "Zaakceptowano brak podpisu." >&2
    exit 1
fi
grep -q 'Nieprawidłowy podpis' error.log
printf 'changed' >> dist/public/rebroker-plugin.zip
if php tools/sign-update.php verify "$repo" "$tag" < test.sig 2> error.log; then
    echo "Zaakceptowano zmienioną paczkę." >&2
    exit 1
fi
grep -q 'Niezgodna suma pliku' error.log
echo "Obie kompilacje są zgodne. Brak podpisu i zmieniona paczka zostały odrzucone."
