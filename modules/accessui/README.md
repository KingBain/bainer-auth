# Access UI

An English and French SimpleSAMLphp theme with an administrator-only branding editor.
It works without Social Login, an OIDC database or gateway rewrite rules.

## Install

1. Use SimpleSAMLphp 2.5.6 or a compatible 2.x release with PHP 8.3+, GD and mbstring. Serve only SSP's public directory.
2. Extract `accessui.zip` into SSP's `modules/` directory. Check for `modules/accessui/src/Branding.php`. Keep the directory name lowercase.
3. Merge [examples/config.php](examples/config.php) into `config/config.php` after the main settings. Keep existing module entries. Set up an SSP administrator password and allow PHP to create or write the private storage directory. The default `data/accessui` is relative to SSP's base directory. An absolute path outside the web root also works.
4. Clear the SSP cache if enabled. Sign in as administrator and open **Branding & Themes** or visit `module.php/accessui/branding` under your SSP base URL. Save a copy and reload it to verify persistence.

The theme replaces the site's active theme and template controller. To roll back, restore the previous settings and disable accessui. Back up the storage directory before upgrading. It contains the catalogue and generated files. Images and CSS are public by design. Keep secrets out of uploaded content.

## Optional per-application branding

Enable the built-in MultiAuth module and set `accessui.source` to its source ID. The theme reads the destination entity ID from saved MultiAuth state. Unknown destinations use the default. Supply an ID-to-label map in `accessui.applications` for the editor, or enable `accessui.oidc` after configuring the OIDC module and migrating its database (gateway integration targets OIDC 6.8.2).

`accessui.themes` and `accessui.clients` seed the first catalogue. After the first save, edit the stored catalogue through the editor. Use lowercase theme IDs starting with a letter. Theme overrides include name, enTitle, frTitle, enText, frText, logo and favicon. Optional `accessui.styles` maps theme IDs to additional stylesheet URLs. `accessui.previewCss` adds an editor preview stylesheet. Use trusted same-origin URLs. When moving domains or changing the SSP base path, update existing absolute media URLs in saved themes and generated CSS.

## Test

From the installed SSP root run `php modules/accessui/tests/run.php` with SSP dependencies installed. This uses temporary storage and no database. Also check admin login, a PNG upload and a sign-in page in both languages on staging.

Licensed under LGPL-2.1-or-later. Includes theme adaptations of SimpleSAMLphp (UNINETT AS and SimpleSAMLphp contributors). See [LICENSE](LICENSE).
