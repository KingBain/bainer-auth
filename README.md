# Authentication gateway

A SimpleSAMLphp-based OpenID Connect gateway for applications that use Google, Microsoft or Apple sign-in.

## Build deployment package

Push to `main` or select **Run workflow** in [Build deployment package](https://github.com/KingBain/bainer-auth/actions/workflows/distribution.yml). Download **deployment-pkg.zip** from the run summary within 30 days. The ZIP includes production dependencies. You can install it without Composer or SSH on the host.

**Using a different domain?** The package includes a preset hostname. Before building, review the hostname references in [gateway configuration](overlay/config/), [public files](webroot/) and [rewrite rules](webroot/.htaccess). Update the base URL, trusted domain, issuer, redirects and callback together. The examples below use `auth.example.com`.

## Install

Use a dedicated HTTPS document root, Apache 2.4 with rewrite rules, `.htaccess` and PATH_INFO enabled, PHP 8.4, and MariaDB. Enable bcmath, cURL, DOM, fileinfo, GD, GMP, iconv, intl, mbstring, OpenSSL, PDO MySQL, sessions, SimpleXML, sodium, tokenizer, XML and zlib.

1. Extract the ZIP into the empty document root. Preserve any hosting provider PHP handler directives. Confirm that the root, `app/` and `private/` each contain a `.htaccess` file. Remove the ZIP.
2. **Before adding credentials**, verify that `/app/blocked.txt` and `/private/blocked.txt` both return HTTP 403. The homepage should return HTTP 503 until configured. Stop if any check fails.
3. Create a dedicated database and user with migration privileges. Set `private/` to `0700`. Copy `private/settings.example.php` to `private/settings.php` with permissions `0600`. Enter the contact email, database settings and at least one provider. PHP needs write access to `private/` and `app/var/`.
4. Register `https://auth.example.com/authoauth2/linkback` with each provider, substituting your domain. For Apple, store the signing key at `private/apple.p8` with permissions `0600`.
5. Open `/module.php/admin/` and sign in as `admin` using `private/initial-password.txt`. Save the password securely and delete the text file.
6. Run migrations at `/module.php/oidc/admin/migrations`. Verify the issuer and key URL in `/.well-known/openid-configuration`. Register applications at `/module.php/oidc/admin/clients` using each application's own callback URL. Test sign-in and logout.

Schedule hourly maintenance using your PHP CLI and document root paths.

```sh
/path/to/php /path/to/document-root/app/modules/cron/bin/cron.php -t hourly
```

## Upgrade

Back up the database and `private/` outside the web root. Stage the new ZIP separately. Preserve existing settings, signing keys, branding, the `ready` marker and host PHP directives. Install the new access rules, repeat both HTTP 403 checks and run migrations. Verify discovery, sign-in and logout before switching traffic. Keep the previous application and matching database backup for rollback.

## Development

Keep [upstream SimpleSAMLphp](ssP/) unchanged. Put gateway changes in [overlay](overlay/), [webroot](webroot/) or the [Access UI](modules/accessui/README.md) and [Social Login](modules/sociallogin/README.md) modules.

To build locally, run `bash .github/scripts/build-distribution.sh` from a clean checkout with Git, Composer 2, PHP 8.4, PDO SQLite, zip and unzip. The script tests a fresh extraction before writing `dist/deployment-pkg.zip`.
