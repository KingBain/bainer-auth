# Authentication gateway

OpenID Connect provider for **https://auth.bainer.ca** on WHC shared hosting. This package uses SimpleSAMLphp 2.5.6, its OIDC module 6.8.2, Cirrus Identity authoauth2 5.2.0 and the Apple adapter 0.5.0. Google and Microsoft use the provider's UserInfo subject. A provider prefix keeps different accounts separate. No email-based merging or local player passwords. SAML IdP mode is off.

## Source layout

For a cPanel installation, download [the WHC distribution](#build-the-whc-distribution). Keep the source checkout outside the web root.

- `ssP/` holds the complete [SimpleSAMLphp v2.5.6 source](https://github.com/simplesamlphp/simplesamlphp/tree/fb4e0f9d5c7f303c4a9e24cd2af04c9545b50459) at commit `fb4e0f9d5c7f303c4a9e24cd2af04c9545b50459`. It is tracked directly in Git. Its nested workflows are upstream reference files.
- `modules/` holds our accessui and sociallogin modules. Their runtime destination is the application's modules directory alongside the built-in modules.
- `overlay/` contains gateway configuration, PHP entry points and public assets. Its contents belong at the application root in staging.
- `webroot/` contains the public dispatcher and rewrite rules.
- The root Composer files define the gateway dependencies for a staged SSP application. The Composer files inside `ssP/` describe upstream alone. Running Composer in the repository root will not assemble the gateway.

## Standalone modules

Download individual ZIPs from [Releases](https://github.com/KingBain/bainer-auth/releases) once published, or copy either folder directly into a configured SSP installation.

- [Access UI](modules/accessui/README.md) includes the bilingual theme, assets and branding editor.
- [Social Login](modules/sociallogin/README.md) maps OAuth subjects to provider-specific UIDs.

The [module workflow](.github/workflows/module-zips.yml) tests each extracted archive on unpatched SSP. Manual runs provide both ZIPs as a workflow artifact. Publishing a GitHub release attaches the two ZIPs separately. These archives contain module source only.

For the gateway, stage both module directories with the matching overlay and webroot. The gateway keeps its existing private branding directory and redirects old editor and media links. The native editor URL is `/module.php/accessui/branding`. Site artwork and custom styles remain in the overlay.

## Build the WHC distribution

Each push to `main` builds the installation ZIP. To rebuild manually, open [Build WHC distribution](https://github.com/KingBain/bainer-auth/actions/workflows/distribution.yml), choose **Run workflow**, select the branch and run it. For a live installation, use a commit whose PR checks passed.

Download **bainer-auth-whc.zip** from the successful run summary within 30 days. Compare its SHA-256 with the summary if needed. Upload the ZIP directly to cPanel. It contains the gateway, locked production dependencies, assets, Apache rules and an example settings file. The workflow never deploys to the host. For a running site, follow [the upgrade procedure](#upgrading-an-existing-whc-installation).

To reproduce locally in a clean checkout with PHP 8.4, the host extensions listed below plus PDO SQLite, Composer 2, Git, zip and unzip, run `bash .github/scripts/build-distribution.sh`. The output is `dist/bainer-auth-whc.zip`.

## WHC installation

1. In cPanel create the subdomain and enable HTTPS with a valid certificate. Choose PHP 8.4.1 or later in the 8.4 series with bcmath, cURL, DOM, fileinfo, GD, GMP, iconv, intl, mbstring, OpenSSL, PDO MySQL, sessions, SimpleXML, sodium, tokenizer, XML and zlib. Check that outgoing HTTPS, PATH_INFO and rewrite rules are available. The PHP process must run as your account. No Composer or SSH is needed on the web host for the packaged installation.
2. Use an **empty, dedicated document root for auth.bainer.ca**. Extract the deployment ZIP directly into that folder with cPanel File Manager. Do not change the document root to a subfolder. Do not overwrite an existing site or cPanel PHP handler. If cPanel created a PHP handler block, preserve it when installing the root rules. Enable Show Hidden Files and check that index.php, module.php, assets/, app/, private/ and .htaccess are at the top level. Both app and private directories must also have their own .htaccess. Remove the uploaded ZIP.

   **Before adding secrets**, check all three URLs in a browser with the network panel open. Both probes must return HTTP 403. The root should return HTTP 503 saying it needs private settings. If the probes show text, a download or another status, stop. Confirm .htaccess, mod_rewrite and Apache 2.4 Require directives with WHC. Test any other domain or parent URL that maps to these folders too. Access restrictions depend on the host enforcing these files.

   - [Protected application check](https://auth.bainer.ca/app/blocked.txt)
   - [Protected settings check](https://auth.bainer.ca/private/blocked.txt)
   - [Public entry point](https://auth.bainer.ca/)

3. Create a separate MariaDB database and dedicated user. Grant privileges on that database only, including table creation and changes for migrations. Use the full cPanel-prefixed names.
4. Set the included **private/** directory to 0700. Inside that folder copy settings.example.php as **settings.php** (0600). Enter contact email, DSN, database user, password and at least one provider. The application must be able to write private and app/var including its subdirectories. Never use 0777.
5. Register a web application with each provider you want to enable. Use the exact HTTPS return URL below. Start with Google. Keep unused provider fields empty and all credentials off GitHub.
6. Open [the admin area](https://auth.bainer.ca/module.php/admin/). Initial configuration generates a per-installation signing key, salt and administrator password locally. Use cPanel File Manager to read **private/initial-password.txt**, store it in a password manager and delete the text file after signing in as **admin**. The password hash remains in admin.hash. Protect and back up the entire private directory and database. Never delete ready or regenerate keys during upgrades.
7. In the admin area run [OIDC database migrations](https://auth.bainer.ca/module.php/oidc/admin/migrations). Check [discovery](https://auth.bainer.ca/module.php/oidc/.well-known/openid-configuration) and [public keys](https://auth.bainer.ca/module.php/oidc/jwks). The issuer must equal https://auth.bainer.ca. Test the riders authentication source under the admin authentication test screen.
8. Schedule the following hourly in cPanel Cron Jobs, substituting the WHC PHP 8.4 CLI path and account name. Web cron is disabled.

       /path/to/php /home/USER/PATH-TO-AUTH-DOCUMENT-ROOT/app/modules/cron/bin/cron.php -t hourly

## Provider registration

Register this same upstream callback for each enabled web provider.

    https://auth.bainer.ca/authoauth2/linkback

- [Google Auth Platform](https://console.cloud.google.com/auth/clients) — Web application, client ID and secret. Configure the consent screen and test users as applicable.
- [Microsoft Entra](https://entra.microsoft.com/) — Web redirect, client ID and client secret **value**. Select the audience for personal Microsoft accounts and organizational accounts for the common endpoint.
- [Apple Developer](https://developer.apple.com/account/) — Services ID linked to a Sign in with Apple App ID, domain, return URL, Team ID and key ID. Store the matching signing key as private/apple.p8 (0600). Apple uses a cross-site form POST, so enabling it switches secure cookies to SameSite=None. Verify this flow on the target browsers before opening registration.

## Register Vélo 514 separately

Use [OIDC clients](https://auth.bainer.ca/module.php/oidc/admin/clients) to register a public browser client. Choose authorization code only, S256 PKCE, the riders source and openid scope. Set the allowed web origin to https://kingbain.github.io for the current game. Register the exact game callback only once the game implements it. Do not reuse the FitnessSyncer callback or the upstream linkback. Do not put client secrets in the game. The game and ghost API are separate projects and still need OIDC integration and authorization checks. A successful provider login does not grant beta access by itself.

## Maintaining the fork

Treat `ssP/` as a read-only copy of a complete upstream release. Renovate skips this tree. Maintain production dependencies in the root Composer files, custom behavior in `modules/`, `overlay/` and `webroot/`, and gateway checks in `tests/`.

The SSP integrity workflow compares the entire Git tree, including dotfiles, modes and symbolic links, with the pinned upstream tree. Run `bash .github/scripts/check-ssp.sh` locally after staging changes. During assembly, the same check verifies original files in the temporary gateway against upstream and both Composer files against the root copies. The gateway may add files. Upstream PHPUnit and coverage run separately in a disposable copy using the upstream lockfile.

For an upgrade, fetch and verify the intended upstream release. Replace the entire `ssP/` directory, including hidden files, from that release. Obtain the new tree ID with `git rev-parse '<verified-upstream-commit>^{tree}'` in the upstream checkout. Update the version, commit and tree pin in `.github/scripts/check-ssp.sh` and the source reference above. Review root dependencies separately, then run both the SSP and gateway checks. Retain upstream licenses.

The distribution workflow tests a fresh extraction with SQLite. Verify login, logout, MariaDB migrations and consent on the host before switching traffic.

## Restoring native module URLs

Keep the registered callback `https://auth.bainer.ca/authoauth2/linkback`. The gateway sets `redirectUri` explicitly for all providers. Apache routes that request internally to `module.php/authoauth2/linkback` without a browser redirect. Deploy a fresh copy of upstream `app/src/SimpleSAML/Module.php` together with both public PHP files and the new root rewrite rules. Clear stale application caches. Refresh OIDC clients from [discovery](https://auth.bainer.ca/.well-known/openid-configuration) and check sign-in with each provider after deployment. The issuer and registered application return URLs are unchanged.

## Upgrading an existing WHC installation

Keep credentials outside the repository. To upgrade, back up the database and private, stage the new ZIP outside the live site. Replace the application and public files during maintenance, preserving private and any WHC PHP handler directives. Install the new root .htaccess and retain both private directory deny files. Repeat both HTTP checks, rerun migrations and recheck login. Never leave backups or extracted source in the document root. Keep the previous database snapshot with the old application for rollback. Rebuild for upstream security updates. The main package uses the upstream [SimpleSAMLphp](https://github.com/simplesamlphp/simplesamlphp/tree/v2.5.6) project manifest with development dependencies removed and federation providers added. Retain upstream licenses when redistributing.

## Migrating from the original layout

This is a breaking deployment. Stage in a fresh document root. Do not unzip over the live installation.

1. Back up the old site and database outside the document root. Verify both new blocked.txt probes before copying credentials.
2. Copy the contents of the existing `bainer-private/` into `private/` including ready, keys, admin.hash, salt, settings and any Apple key. Keep the new deny file and 0700 directory permissions. Do not copy the old application, sessions or caches. Users will sign in again.
3. Update the cron path to `app/modules/cron/bin/cron.php`. Enable GD for PNG/JPEG uploads. Keep any host-specific PHP handler directives.
4. Verify that the provider callbacks use **https://auth.bainer.ca/authoauth2/linkback**. Use the module.php segment in bookmarks and pinned API URLs. Refresh clients from [discovery](https://auth.bainer.ca/.well-known/openid-configuration). The issuer and game return URL stay unchanged.
5. Switch roots, verify both probes and the discovery endpoints, and test admin, sign-in, language switching and logout. To roll back, restore the old root, database, callbacks and cron job together.

The public `index.php` serves the branded welcome page. The public `module.php` runs the same access checks and delegates to the protected SSP dispatcher. Apache accepts the previous short paths as internal aliases. Keep the module allowlist in `webroot/.htaccess` in sync with the published modules.

## Branding & Themes

After running OIDC migrations, open [Branding & Themes](https://auth.bainer.ca/module.php/accessui/branding) as an SSP administrator. Edit a theme or enter a new lowercase ID to save a copy. Save a new theme before assigning it to registered clients. Select a default for unassigned clients, logout and the bilingual public welcome page. The welcome page uses the default title and artwork with instructions to start sign-in from an application. The preview uses sample providers.

The first save imports the settings.php branding map. Subsequent edits live in private/branding/themes.json. Back up that directory with your keys. Selection comes from saved MultiAuth state. A URL parameter cannot select a login brand. The editor changes presentation only. Images are decoded and re-encoded as PNG. Generated style sheets and artwork are public by content hash, including previous versions. Upload only public artwork. The editor accepts PNG/JPEG up to 2 MiB and 2400 pixels per side. Allow enough PHP POST space for three files.
