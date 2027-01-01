# Bainer Auth

OpenID Connect provider for **https://auth.bainer.ca** on WHC shared hosting. This package uses SimpleSAMLphp 2.5.6, its OIDC module 6.8.2, Cirrus Identity authoauth2 5.2.0 and the Apple adapter 0.5.0. Google and Microsoft use the provider's UserInfo subject. A provider prefix keeps different accounts separate. No email-based merging or local player passwords. SAML IdP mode is off.

## Choose your ZIP

- **bainer-auth-whc-public.zip** includes the web application and Composer dependencies. Extract this one on WHC.
- **bainer-auth-source-public.zip** contains the packaging source, configuration, dependency lock and tests for rebuilding. It does not contain an installed server.

Download the latest successful **WHC deployment packages** artifact in [Actions](https://github.com/KingBain/bainer-auth/actions). If downloaded as a combined artifact, unzip that outer archive on your computer first. SHA256SUMS covers the two inner archives.

## WHC installation

1. In cPanel create the subdomain and enable HTTPS with a valid certificate. Choose PHP 8.4.1 or later in the 8.4 series with bcmath, cURL, DOM, fileinfo, GMP, iconv, intl, mbstring, OpenSSL, PDO MySQL, sessions, SimpleXML, sodium, tokenizer, XML and zlib. Check that outgoing HTTPS, PATH_INFO and rewrite rules are available. The PHP process must run as your account. No Composer or SSH is needed on the web host for the packaged installation.
2. Use an **empty, dedicated document root for auth.bainer.ca**. Extract the deployment ZIP directly into that folder with cPanel File Manager. Do not change the document root to a subfolder. Do not overwrite an existing site or cPanel PHP handler. If cPanel created a PHP handler block, preserve it when installing the root rules. Enable Show Hidden Files and check that index.php, module.php, assets/, bainer-auth/, bainer-private/ and .htaccess are at the top level. Both bainer-* directories must also have their own .htaccess. Remove the uploaded ZIP.

   **Before adding secrets**, check all three URLs in a browser with the network panel open. Both probes must return HTTP 403. The root should return HTTP 503 saying it needs private settings. If the probes show text, a download or another status, stop. Confirm .htaccess, mod_rewrite and Apache 2.4 Require directives with WHC. Test any other domain or parent URL that maps to these folders too. Access restrictions depend on the host enforcing these files.

   - [Protected application check](https://auth.bainer.ca/bainer-auth/blocked.txt)
   - [Protected settings check](https://auth.bainer.ca/bainer-private/blocked.txt)
   - [Public entry point](https://auth.bainer.ca/)

3. Create a separate MariaDB database and dedicated user. Grant privileges on that database only, including table creation and changes for migrations. Use the full cPanel-prefixed names.
4. Set the included **bainer-private/** directory to 0700. Inside that folder copy settings.example.php as **settings.php** (0600). Enter contact email, DSN, database user, password and at least one provider. The application must be able to write bainer-private and bainer-auth/var including its subdirectories. Never use 0777.
5. Register a web application with each provider you want to enable. Use the exact HTTPS return URL below. Start with Google. Keep unused provider fields empty and all credentials off GitHub.
6. Open [the admin area](https://auth.bainer.ca/module.php/admin/). Initial configuration generates a per-installation signing key, salt and administrator password locally. Use cPanel File Manager to read **bainer-private/initial-password.txt**, store it in a password manager and delete the text file after signing in as **admin**. The password hash remains in admin.hash. Protect and back up the entire private directory and database. Never delete ready or regenerate keys during upgrades.
7. In the admin area run [OIDC database migrations](https://auth.bainer.ca/module.php/oidc/admin/migrations). Check [discovery](https://auth.bainer.ca/module.php/oidc/.well-known/openid-configuration) and [public keys](https://auth.bainer.ca/module.php/oidc/jwks). The issuer must equal https://auth.bainer.ca. Test the riders authentication source under the admin authentication test screen.
8. Schedule the following hourly in cPanel Cron Jobs, substituting the WHC PHP 8.4 CLI path and account name. Web cron is disabled.

       /path/to/php /home/USER/PATH-TO-AUTH-DOCUMENT-ROOT/bainer-auth/modules/cron/bin/cron.php -t hourly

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

Keep credentials outside the repository. To upgrade, back up the database and bainer-private, stage the new ZIP outside the live site. Replace the application and public files during maintenance, preserving bainer-private, all three access files and any WHC PHP handler directives. Repeat both HTTP checks, rerun migrations and recheck login. Never leave backups or extracted source in the document root. Keep the previous database snapshot with the old application for rollback. Rebuild for upstream security updates. The main package uses the upstream [SimpleSAMLphp](https://github.com/simplesamlphp/simplesamlphp/tree/v2.5.6) project manifest with development dependencies removed and federation providers added. Retain upstream licenses when redistributing.

## Sign-in branding and language

The MultiAuth picker reads the OIDC client's identifier from the saved MultiAuth state for this request. The default mapping in overlay/config/config.php uses the public client ID from the Vélo 514 backend PKCE example. Compare it with the client ID registered in OIDC administration. To replace the mapping, add this entry to the returned array in bainer-private/settings.php using the registered public ID.

```php
'branding' => ['YOUR_REGISTERED_CLIENT_ID' => 'velo514'],
```

Use an empty array to disable app branding. Unknown clients and logout stay neutral. The mapping only affects presentation. The diagnostic callback shares branding when it uses the same client.

Edit overlay/modules/accessui/locales/{fr,en}/LC_MESSAGES/accessui.po to change the copy. Keep message IDs and %provider% intact. SSP reads PO files directly. The Vélo 514 colours and artwork are in overlay/public/assets/velo514.css, velo514-mark.svg and montreal.svg.

For a theme-only upgrade from PR #1, back up the current files outside the web root. From the built WHC ZIP install assets/ and bainer-auth/modules/accessui/ before updating bainer-auth/config/config.php. Preserve local settings and keys. Start a fresh login with the mapped client and an unmapped client, switch languages and verify the provider choices. Restore the prior theme files and config together to roll back.
