#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
root=$PWD
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
site=$tmp/site
app=$site/bainer-auth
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
find config modules/bainer modules/accessui -name "*.php" -print0 | xargs -0 -n1 php -l
cd "$site"
cp -R "$root/webroot/." .
mv bainer-auth/public/assets .
mkdir -m 700 bainer-private
for dir in bainer-auth bainer-private; do
    cp "$root/deny.htaccess" "$dir/.htaccess"
    echo 'If this text is visible over HTTP, STOP before adding credentials.' > "$dir/blocked.txt"
done
cp "$root/README.md" "$root/settings.example.php" bainer-private/
php -l index.php
php -l module.php
php -l bainer-auth/guard.php
zip -qr "$tmp/bainer-auth-whc-public.zip" .htaccess index.php module.php assets bainer-auth bainer-private
# Test the extracted layout before publishing. Never package test-generated data.
mkdir "$tmp/check"
unzip -q "$tmp/bainer-auth-whc-public.zip" -d "$tmp/check"
cd "$tmp/check"
for path in .htaccess bainer-auth/.htaccess bainer-private/.htaccess; do test -s "$path"; done
test -s assets/access-v1.css
for asset in velo514.css velo514-mark.svg montreal.svg; do test -s "assets/$asset"; done
test -s bainer-auth/modules/accessui/themes/modern/default/access.twig
php "$root/tests/smoke.php" "$tmp/check/bainer-auth"
cd "$root"
git archive --prefix=bainer-auth-source/ --format=zip -o "$tmp/bainer-auth-source-public.zip" HEAD
for f in "$tmp"/bainer-auth-*.zip; do
    unzip -tq "$f"
    mv "$f" dist/
done
cd dist
sha256sum bainer-auth-{whc,source}-public.zip > SHA256SUMS
