# Bainer Auth

OpenID Connect provider for **https://auth.bainer.ca** on WHC shared hosting. This package uses SimpleSAMLphp 2.5.6, its OIDC module 6.8.2, Cirrus Identity authoauth2 5.2.0 and the Apple adapter 0.5.0. Google and Microsoft use the provider's UserInfo subject. A provider prefix keeps different accounts separate. No email-based merging or local player passwords. SAML IdP mode is off.

## Choose your ZIP

- **bainer-auth-whc.zip** includes the web application and Composer dependencies. Extract this one on WHC.
- **bainer-auth-source.zip** contains the packaging source, configuration, dependency lock and tests for rebuilding. It does not contain an installed server.

Download the latest successful **WHC deployment packages** artifact in [Actions](https://github.com/KingBain/bainer-auth/actions). If downloaded as a combined artifact, unzip that outer archive on your computer first. SHA256SUMS covers the two inner archives.

## WHC installation

1. In cPanel create the subdomain and enable HTTPS with a valid certificate. Choose PHP 8.4 with bcmath, cURL, DOM, fileinfo, GMP, iconv, intl, mbstring, OpenSSL, PDO MySQL, sessions, SimpleXML, sodium, tokenizer, XML and zlib. Check that outgoing HTTPS, PATH_INFO and rewrite rules are available. The PHP process must run as your account. No Composer or SSH is needed on the web host for the packaged installation.
2. Extract the WHC ZIP in **your account home outside public_html and every other web root**. Set the subdomain document root to **/home/USER/bainer-auth/public** only. The file public/.htaccess must be present. If WHC restricts the document root to public_html, ask WHC to allow the private layout before deploying. Never expose the entire installation.
3. Create a separate MariaDB database and dedicated user. Grant privileges on that database only, including table creation and changes for migrations. Use the full cPanel-prefixed names.
4. Create **/home/USER/bainer-private** next to bainer-auth. Set it to 0700. Copy settings.example.php into it as **settings.php** (0600). Enter contact email, DSN, database user, password and at least one provider. The application must be able to write bainer-private and bainer-auth/var including its subdirectories. Never use 0777.
5. Register a web application with each provider you want to enable. Use the exact HTTPS return URL below. Start with Google. Keep unused provider fields empty and all credentials off GitHub.
6. Open [the admin area](https://auth.bainer.ca/module.php/admin/). Initial configuration generates a per-installation signing key, salt and administrator password locally. Use cPanel File Manager to read **bainer-private/initial-password.txt**, store it in a password manager and delete the text file after signing in as **admin**. The password hash remains in admin.hash. Protect and back up the entire private directory and database. Never delete ready or regenerate keys during upgrades.
7. In the admin area run [OIDC database migrations](https://auth.bainer.ca/module.php/oidc/admin/migrations). Check [discovery](https://auth.bainer.ca/module.php/oidc/.well-known/openid-configuration) and [public keys](https://auth.bainer.ca/module.php/oidc/jwks). The issuer must equal https://auth.bainer.ca. Test the riders authentication source under the admin authentication test screen.
8. Schedule the following hourly in cPanel Cron Jobs, substituting the WHC PHP 8.4 CLI path and account name. Web cron is disabled.

       /path/to/php /home/USER/bainer-auth/modules/cron/bin/cron.php -t hourly

## Provider registration

Register this same upstream callback for each enabled web provider.

    https://auth.bainer.ca/module.php/authoauth2/linkback

- [Google Auth Platform](https://console.cloud.google.com/auth/clients) — Web application, client ID and secret. Configure the consent screen and test users as applicable.
- [Microsoft Entra](https://entra.microsoft.com/) — Web redirect, client ID and client secret **value**. Select the audience for personal Microsoft accounts and organizational accounts for the common endpoint.
- [Apple Developer](https://developer.apple.com/account/) — Services ID linked to a Sign in with Apple App ID, domain, return URL, Team ID and key ID. Store the matching signing key as bainer-private/apple.p8 (0600). Apple uses a cross-site form POST, so enabling it switches secure cookies to SameSite=None. Verify this flow on the target browsers before opening registration.

## Register Vélo 514 separately

Use [OIDC clients](https://auth.bainer.ca/module.php/oidc/admin/clients) to register a public browser client. Choose authorization code only, S256 PKCE, the riders source and openid scope. Set the allowed web origin to https://kingbain.github.io for the current game. Register the exact game callback only once the game implements it. Do not reuse the FitnessSyncer callback or the upstream linkback. Do not put client secrets in the game. The game and ghost API are separate projects and still need OIDC integration and authorization checks. A successful provider login does not grant beta access by itself.

## Updates and rebuilding

Build from a clean checkout using Git, PHP 8.4 with the above modules plus PDO SQLite for tests, Composer 2, Bash, tar, zip and unzip. Run `bash build.sh`. The build verifies the upstream commit, installs locked dependencies, audits packages, packs an untouched runtime, tests disposable SQLite migrations, subject separation and provider requests, then tests the ZIPs. No provider credentials are used in these tests. Test real login, logout, MariaDB and client consent on the host before production.

Keep credentials outside the repository. To upgrade, back up the database and bainer-private, stage a new application folder alongside the old one, switch the document root, rerun migrations and recheck login. Keep the previous database snapshot with the old application for rollback. Rebuild for upstream security updates. The main package uses the upstream [SimpleSAMLphp](https://github.com/simplesamlphp/simplesamlphp/tree/v2.5.6) project manifest with development dependencies removed and federation providers added. Retain upstream licenses when redistributing.
