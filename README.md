# OpenWoo Companion WordPress Plugin

Installable WordPress / WooCommerce companion plugin for the OpenWoo suite (Webapp + iOS PWA + native iOS client).

## What it provides

- Exposes the `/wp-json/openwoo/v1/*` REST API for the OpenWoo Webapp, iOS PWA, and native iOS clients.
- Authenticates via **standard WooCommerce REST API keys** (`ck_`/`cs_`), **WordPress Application Passwords**, or **revocable Bearer session tokens** (`POST /auth/session`, stored as SHA-256 hashes only).
- Enforces **per-route WordPress user capability checks** (`edit_shop_orders`, `edit_products`, `list_users`, `manage_woocommerce`) plus API key read/write scope enforcement and per-IP rate limiting.
- Implements **explicitly allowlisted CORS** scoped exclusively to `/openwoo/v1/*` routes so browser/PWA clients can connect safely.
- Writes **ShipStation-compatible** tracking metadata (`_tracking_number`, `_tracking_carrier`, `_tracking_date`) and optional automatic status transitions.
- Provides a **WooCommerce → OpenWoo Companion** WP Admin screen for pairing by QR or JSON, managing the CORS allowlist and session timeout, and revoking all active sessions.
- Declares WooCommerce HPOS (`custom_order_tables`) compatibility.

## Installation

1. Copy the entire plugin directory into `wp-content/plugins/openwoo-companion/` on your WordPress site. Include `openwoo-companion.php`, `includes/`, `assets/`, and `languages/`.
2. Activate in **WP Admin → Plugins** or via WP-CLI: `wp plugin activate openwoo-companion`.
3. Configure allowed webapp origins under **WooCommerce → OpenWoo Companion**.

## Pair a phone or web app

1. From **WooCommerce → OpenWoo Companion**, choose the key permissions and select **Generate pairing QR**. Use **Read Only** for browsing or **Read/Write** for updates.
2. In OpenWoo, open the store connection form, select **Scan QR Code**, and scan the code shown in WordPress. Review the store details and finish connecting in the app. Use **Copy JSON** on the WordPress screen if you're pairing on the same device or can't scan the code.
3. Use **Manage WooCommerce API keys** to revoke a pairing key when you no longer need it. The QR and JSON contain the API credentials and should be kept private. The key stays valid until revoked.

The WordPress page renders the QR in the browser with the bundled [qrcode-generator 2.0.4](https://github.com/kazuhikoarase/qrcode-generator/releases/tag/js2.0.4), under the [MIT license](assets/vendor/qrcode-LICENSE.txt).

## Languages

The admin screen follows the user's WordPress language. Choose it under
**Users → Profile → Language** or set the site default in **Settings →
General → Site Language**. Companion REST messages follow the WordPress
request locale, which defaults to the site language for app requests. API
routes, error codes, and request and response fields stay the same.

OpenWoo bundles Arabic, Bengali, Chinese (Simplified and Traditional), Czech, Danish,
Dutch, Estonian, Finnish, French, German, Hindi, Indonesian, Italian, Japanese,
Korean, Latvian, Lithuanian, Malay (Malaysia), Norwegian Bokmål, Persian,
Polish, Portuguese (Brazil and Portugal), Romanian, Russian, Spanish, Swahili, Swedish,
Thai, Turkish, Ukrainian, and Vietnamese. WordPress
language packs can supply a regional translation. Otherwise, regional
variants use the bundled translation for their language, and unsupported
languages use English.

To update the source catalog and compile a translation with WP-CLI and GNU
gettext, run these commands from the plugin directory.

```sh
wp i18n make-pot . languages/openwoo-companion.pot --exclude=languages,tests,assets/vendor
msgfmt --check --check-format -o languages/openwoo-companion-fr_FR.mo languages/openwoo-companion-fr_FR.po
```

## WordPress.org releases

Run `make plugin-package` to build `dist/openwoo-companion.zip` and check that
the version in `readme.txt` matches the plugin header. Test the ZIP on a clean
WordPress installation with WooCommerce and run WordPress.org Plugin Check
against the installed package.

Submit the ZIP through the [WordPress.org Plugin Directory](https://wordpress.org/plugins/developers/add/)
under the [tsugadigital account](https://profiles.wordpress.org/tsugadigital/).
After approval, publish the package contents in the assigned SVN repository
and tag the same version as the readme's Stable Tag. Put directory icons in
the SVN repository's top-level `assets` directory.

## Verification

```sh
make plugin-test
# or: php tests/run-tests.php
make plugin-i18n-test # Requires GNU gettext.
make plugin-pairing-test # Requires Node.js.
```

Standard WooCommerce REST v3 access from native iOS does not require this plugin; when installed, the iOS app automatically uses `openwoo/v1` for dashboard summaries and tracking assignment and falls back to `wc/v3` otherwise. Push notification device registration (`POST/DELETE devices`) remains unimplemented.

## License and security reports

OpenWoo Companion is available under GPL-2.0-or-later. The bundled QR library
retains its MIT license. See [the project license](LICENSE) and
[the QR library notice](assets/vendor/qrcode-LICENSE.txt).

Send security reports privately to openwoo@protonmail.com. Include affected
versions and the expected behavior. Omit store credentials and customer data.
