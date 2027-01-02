#!/usr/bin/env bash
# Run from a clean repository checkout. Keep test state outside the archive.
set -euo pipefail
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
site="$work/site"
app="$site/app"
archive="$work/bainer-auth-whc.zip"

mkdir "$site"
cp -a ssP "$app"
cp composer.json composer.lock "$app/"
(
    cd "$app"
    composer validate --check-lock --no-check-publish
    composer install --no-dev --prefer-dist --no-interaction --no-progress --no-scripts
    composer check-platform-reqs --no-dev
)
cp -a modules/. "$app/modules/"
cp -a overlay/. "$app/"
bash .github/scripts/check-ssp.sh "$app"

# Remove upstream development material only after checking the staged tree.
rm -rf "$app"/{.github,tests,docs,phpunit.xml,phpunit.xml.dist,.gitignore,.gitattributes} \
    "$app"/{tools,phpcs.xml,phpstan*.neon,codecov.yml,TESTING.md} \
    "$app"/modules/*/{tests,.github,.test-secrets,docker,conformance-tests} \
    "$app/vendor/simplesamlphp/xml-security/resources/keys"
mkdir -p "$app"/var/{cache,log,sessions,oidc}
cp -a webroot/. "$site/"
mv "$app/public/assets" "$site/assets"
mkdir -m 700 "$site/private"
cp settings.example.php "$site/private/"
for dir in "$app" "$site/private"; do
    cp deny.htaccess "$dir/.htaccess"
    echo 'Access must be denied' > "$dir/blocked.txt"
done

# Include dotfiles and empty writable directories. Store regular files for cPanel.
(cd "$site" && zip -q -r -X -MM "$archive" .)
check="$work/extracted"
unzip -q "$archive" -d "$check"
cmp webroot/.htaccess "$check/.htaccess"
cmp deny.htaccess "$check/app/.htaccess"
cmp deny.htaccess "$check/private/.htaccess"
cmp settings.example.php "$check/private/settings.example.php"
for file in index.php module.php app/vendor/autoload.php app/blocked.txt private/blocked.txt \
    app/modules/oidc/config/module_oidc.php.dist app/modules/authoauth2/src/ConfigTemplate.php; do
    test -s "$check/$file"
done
test -d "$check/assets/base/css"
test -z "$(find "$check/private" -mindepth 1 ! -name .htaccess ! -name blocked.txt ! -name settings.example.php -print -quit)"
test -z "$(find "$check/app/var" -type f ! -name .gitignore ! -name .gitkeep ! -name .htaccess -print -quit)"
if find "$check" -type f \( -iname '*.key' -o -iname '*.p8' -o -iname '*.p12' -o -name 'privkey.pem' \) -print -quit | grep -q .; then
    echo 'Unexpected key file in the distribution' >&2
    exit 1
fi
php tests/smoke.php "$check/app" | tee "$work/smoke.log"
grep -Fxq 'Offline smoke checks passed.' "$work/smoke.log"
mkdir -p dist
mv "$archive" dist/
sha256sum dist/bainer-auth-whc.zip
