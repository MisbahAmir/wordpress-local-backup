=== EDD Required WhatsApp Phone ===
Contributors: ahsanabdullah
Tags: easy digital downloads, edd, checkout, phone, whatsapp, required field
Requires at least: 6.2
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Makes the EDD checkout phone field required, renames it to "Your Whatsapp Number", and adds helper text. Uses the default EDD phone field only.

== Description ==

EDD Required WhatsApp Phone extends Easy Digital Downloads so that when the built-in Phone field is enabled on checkout, it becomes required and is customized for WhatsApp support.

= Features =

* **Required field** – When the Phone field is enabled in EDD settings, customers cannot complete checkout without entering a phone number (same behavior as email).
* **Custom label** – Changes the checkout label from "Phone Number" to "Your Whatsapp Number".
* **Helper text** – Adds the description below the field: "Please share your active WhatsApp number so we can assist you more quickly and effectively".
* **Required indicator** – Shows the red asterisk (*) next to the field, like other required fields (e.g. Email, First Name).
* **Uses EDD default field** – No duplicate or custom field; the same EDD phone field is used everywhere (orders, customer profile, receipts).

= Requirements =

* [Easy Digital Downloads](https://wordpress.org/plugins/easy-digital-downloads/) plugin must be installed and activated.
* WordPress 6.2 or higher.
* PHP 7.4 or higher.

== Installation ==

1. Install and activate [Easy Digital Downloads](https://wordpress.org/plugins/easy-digital-downloads/).
2. Upload the plugin files to `/wp-content/plugins/edd-required-whatsapp-phone/`, or install the plugin through the WordPress Plugins screen.
3. Activate the plugin through the Plugins screen in WordPress.
4. Go to **Downloads → Settings → Payments → Checkout**.
5. Under **Checkout Address Fields**, enable **Phone** (toggle ON).
6. Click **Save Changes**.

The phone field will now be required on checkout, show as "Your Whatsapp Number" with the red required asterisk and the helper text below it.

== Frequently Asked Questions ==

= Do I need to create a new field? =

No. This plugin customizes the existing EDD phone field. The same field is used for orders, customer data, and receipts.

= What if I disable the Phone field in EDD settings? =

If you turn off the Phone field under Checkout Address Fields, this plugin does nothing. The requirement and custom label/description only apply when Phone is enabled.

= Does it work with the block-based checkout? =

Yes. The required behavior, label, and red asterisk work on both classic and block checkout. The description is injected on block checkout so it displays correctly.

== Changelog ==

= 1.0.0 =
* Initial release.
* Makes EDD checkout phone field required when enabled.
* Renames label to "Your Whatsapp Number".
* Adds helper text below the field.
* Shows red required asterisk; works with EDD block checkout.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
