#!/usr/bin/env bash
# Run from the repository root. No network or upstream checkout is needed.
set -euo pipefail

# SimpleSAMLphp v2.5.6, commit fb4e0f9d5c7f303c4a9e24cd2af04c9545b50459
expected=fee324f435abe5797b98c8bb05b152ff21021876
actual=$(git write-tree --prefix=ssP/)
if [[ "$actual" != "$expected" ]]; then
    echo "Unexpected ssP/ tree: $actual (expected $expected). Keep gateway changes outside ssP/." >&2
    exit 1
fi
git diff --exit-code --name-status -- ssP/
echo "Verified upstream SSP tree $actual"

# In a disposable gateway, only the two manifests come from the repository
# root. Compare tracked files before moving public assets to the web root.
if [[ $# -eq 1 ]]; then
    app=$(realpath "$1")
    cmp composer.json "$app/composer.json"
    cmp composer.lock "$app/composer.lock"
    tmp=$(mktemp -d)
    trap 'rm -rf "$tmp"' EXIT
    export GIT_INDEX_FILE="$tmp/index"
    git read-tree "$expected"
    git --work-tree="$app" diff --exit-code --name-status "$expected" -- . \
        ':(exclude)composer.json' ':(exclude)composer.lock'
    echo 'Verified staged SSP files and gateway manifests'
fi
