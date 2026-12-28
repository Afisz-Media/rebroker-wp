#!/usr/bin/env bash
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")/.."
repo=Afisz-Media/rebroker-wp
case "$(git remote get-url origin)" in
    "https://github.com/$repo"|"https://github.com/$repo.git"|"git@github.com:$repo.git") ;;
    *) echo "Sprawdź origin. Wydania są podpisywane tylko dla $repo." >&2; exit 1 ;;
esac
tag=${1:-}
if [[ $# != 1 || ! "$tag" =~ ^v[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
    echo "Użycie: bash tools/prepare-public-tag.sh vX.Y.Z" >&2
    exit 1
fi
commit=$(git rev-parse HEAD)
if [[ -n "$(git status --porcelain)" || $(git branch --show-current) != main || "$commit" != "$(git rev-parse origin/main)" ]]; then
    echo "Przygotuj czysty, sprawdzony main zgodny z origin/main." >&2
    exit 1
fi
if git show-ref --verify --quiet "refs/tags/$tag"; then
    echo "Tag $tag już istnieje." >&2
    exit 1
fi
if [[ $(composer --no-plugins --version --no-ansi 2>/dev/null | awk 'NR == 1 {print $3}') != 2.11.4 ]]; then
    echo "Użyj tej samej wersji Composera co w Actions (2.11.4)." >&2
    exit 1
fi

# Użyj dokładnych plików commitu, niezależnie od ustawień końców linii w katalogu roboczym.
stage=$(mktemp -d)
trap 'rm -rf -- "$stage"' EXIT
git -c core.autocrlf=false -c core.eol=lf archive "$commit" | tar -xf - -C "$stage"
bash "$stage/build-plugin.sh" --public-repo "$repo"
signature=$(php "$stage/tools/sign-update.php" sign "$repo" "$tag")
git tag -a "$tag" "$commit" -m "Rebroker ${tag#v}" -m "Rebroker-Signature: $signature"
echo "Utworzono lokalny tag $tag dla $commit. Publikację uruchomi git push origin refs/tags/$tag"
