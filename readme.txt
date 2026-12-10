=== OpenWoo Companion ===
Contributors: tsugadigital
Tags: woocommerce, orders, inventory, qr code, shipping
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Connect your WooCommerce store to OpenWoo to manage orders, shipping, and inventory.

== Description ==

OpenWoo Companion connects your WooCommerce store to the OpenWoo web app and native clients. Pair a device from WordPress using a QR code or pairing JSON, or connect the web app using WooCommerce REST API credentials or a WordPress Application Password.

* View order summaries, update order status, and add private order notes.
* Manage product stock and prices, including variations.
* View customer details using an account with the required WordPress permissions.
* Save tracking numbers and carriers using ShipStation-compatible order metadata.
* Allow specific web app origins and revoke all OpenWoo web sessions from WordPress.

Requires WooCommerce 8.0 or later and a store served over HTTPS. OpenWoo Companion is an independent integration by Tsuga Digital.

OpenWoo clients connect through the WordPress REST API at `/wp-json/`. If your site uses Plain permalinks, choose a different structure under **Settings > Permalinks** and confirm that `/wp-json/` returns JSON before pairing.

= OpenWoo web app and data =

The [OpenWoo web app](https://openwoo.vercel.app/app) is hosted separately. The plugin does not contact it or send telemetry. When a merchant opens the app and connects a store, the browser sends authenticated requests directly to the store. The merchant must add the app's origin to the Companion settings before browser requests are allowed. Store data is returned to the connected client according to the account and API key permissions.

The plugin stores hashed web session tokens and their expiry and permissions on the WordPress site. WooCommerce manages the API keys used for pairing. The QR code is generated locally by the bundled [qrcode-generator library](https://github.com/kazuhikoarase/qrcode-generator/tree/js2.0.4/js), licensed under the MIT license.

== Installation ==

1. Install and activate WooCommerce, then upload and activate OpenWoo Companion under **Plugins**.
2. Open **WooCommerce > OpenWoo Companion**.
3. If you use the web app, add `https://openwoo.vercel.app` under **Allowed Webapp Origins** and save. For a self-hosted OpenWoo web app, add its origin instead.
4. Choose **Read Only** to browse or **Read/Write** to make updates, then select **Generate pairing QR**. Scan it in OpenWoo or copy the pairing JSON if you are setting up on the same device.

See the [OpenWoo setup guide](https://openwoo.vercel.app/#setup) for direct links to your WordPress admin screens.

== Frequently Asked Questions ==

= Does this work with WooCommerce High-Performance Order Storage? =

Yes. Companion declares compatibility with High-Performance Order Storage and uses WooCommerce's order APIs.

= How can I contact support? =

Email openwoo@protonmail.com with the plugin version and the step where you need help. Keep pairing codes, API keys and customer details out of support messages.

= Can I share a pairing QR code? =

Keep the QR and pairing JSON private. They contain a WooCommerce consumer key and secret. If either is exposed, revoke its key in **WooCommerce > Settings > Advanced > REST API** and revoke any affected web sessions.

= What happens when I delete the plugin? =

Uninstall removes Companion settings and stored web sessions. It preserves WooCommerce orders and their tracking metadata. WooCommerce API keys that were created during pairing remain valid until revoked in WooCommerce.

== Changelog ==

= 1.0.1 =
* Prepare the plugin for the WordPress.org directory.
* Includes QR and JSON pairing, revocable web sessions, order and inventory tools, and WooCommerce High-Performance Order Storage compatibility.
