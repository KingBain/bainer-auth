#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
root=$PWD
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
app=$tmp/bainer-auth
mkdir -p "$app" "$root/dist"
git clone -q --depth 1 --branch v2.5.6 https://github.com/simplesamlphp/simplesamlphp.git "$tmp/core"
test "$(git -C "$tmp/core" rev-parse HEAD)" = fb4e0f9d5c7f303c4a9e24cd2af04c9545b50459
git -C "$tmp/core" archive HEAD | tar -x -C "$app"
cp composer.json composer.lock "$app/"
cd "$app"
composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts
composer check-platform-reqs --no-dev
composer audit --locked --no-dev
cp -R "$root/overlay/." .
mkdir -p var/{cache,log,sessions,oidc}
chmod 700 var var/*
test -d public/assets/base/css
test -f modules/oidc/config/module_oidc.php.dist
test -f modules/authoauth2/src/ConfigTemplate.php
# Omit upstream testing keys and sample projects.
rm -rf vendor/simplesamlphp/xml-security/resources/keys modules/authoauth2/samples modules/oidc/conformance-tests
rm -rf modules/oidc/docker modules/authoauth2/.test-secrets modules/authoauth2/docker
find modules vendor -type d \( -name tests -o -name .github \) -prune -exec rm -rf {} +
if find . -type f \( -name "*.key" -o -name "*.p8" -o -name "settings.php" -o -name "admin.hash" \) -print | grep .; then exit 1; fi
find config modules/bainer -name "*.php" -print0 | xargs -0 -n1 php -l
cd "$tmp"
cp "$root/README.md" "$root/settings.example.php" .
zip -qr "$tmp/bainer-auth-whc.zip" bainer-auth README.md settings.example.php
# Only run the tests on a disposable copy AFTER packing the untouched web tree.
php "$root/tests/smoke.php" "$app"
cd "$root"
git archive --prefix=bainer-auth-source/ --format=zip -o "$tmp/bainer-auth-source.zip" HEAD
for f in "$tmp"/bainer-auth-*.zip; do
    unzip -tq "$f"
    mv "$f" dist/
done
cd dist
sha256sum bainer-auth-{whc,source}.zip > SHA256SUMS
