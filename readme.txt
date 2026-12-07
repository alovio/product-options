=== Alovio Product Options – Extra Product Fields & Add-Ons for WooCommerce ===
Contributors: 74h1r
Donate link: https://alovio.org/donate
Tags: product options, extra fields, add-ons, conditional logic, woocommerce
Requires at least: 6.4
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 2.8.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

18 field types, conditional logic, a price per option, formula pricing and a live price breakdown — a complete product configurator, 100% free.

== Description ==

**Alovio Product Options** turns WooCommerce products into configurable products. Add extra fields and paid add-ons, show or hide them with conditional logic, price them per unit, per character, as a percentage or with a formula — and let shoppers watch a live price breakdown update as they choose.

Everything is free. No Pro version, no locked features, no upsell screens.

= Build once, apply everywhere =

Create an **option group** in the visual builder and apply it to **all products**, whole **categories**, or hand-picked products. Priorities control the order when several groups meet on one product. A slim panel on the product-edit screen shows exactly which groups apply, with one-click deep links.

= 18 field types =

Text, text area, number, checkbox, multiple choice (radio), dropdown, **button group**, **colour swatch**, **image swatch**, **quantity stepper**, date, time, email, phone, URL, **file upload** (secure, rate-limited, MIME-verified — up to 10 files per field, each removable), surcharge, and section heading.

= Conditional logic — all of it free =

Show, hide or require any field based on other fields, with **multi-condition AND/OR rules** and five operators (*is, is not, contains, greater than, less than*). The builder previews rules live: set a value in the simulation bar and watch fields appear and disappear exactly as they will on the product page.

= A price per option =

Selling sizes, materials or finishes? Give **every choice its own price** — *21x30 +399, 30x40 +499, 50x70 +799* — in dropdowns, radio buttons, button groups, colour and image swatches. Prices appear beside each choice automatically, so shoppers compare before they pick.

= Five pricing modes =

* **Fixed** — a flat add-on price.
* **Per unit** — price × the number entered (number and quantity fields).
* **Per character** — price × text length (engraving!).
* **Percentage** — a share of the product price, variation-aware.
* **Formula** — decimal-safe expressions over your fields: `{width} * {height} * 0.85`, with `min()`, `max()`, `round()`.

= Live price breakdown =

Instead of a mystery total, shoppers see an itemized box: base price, each chosen option with its cost, and the final total — updating live, following the selected variation, formatted in your store currency.

= A builder you'll actually enjoy =

The full-screen builder shows your fields **as the customer sees them**, with drag-and-drop ordering, undo, ⌘S save, a preview-as-customer simulation bar and a live options total. Start from one of **six templates** — gift options, engraving, t-shirt designer, made-to-order dimensions, delivery date, donation — or import/export groups as JSON between sites.

= Built right =

* **HPOS compatible** (High-Performance Order Storage).
* **Accessible** — fieldset/legend structure, ARIA attributes, focus styles, inline validation messages.
* **Translatable & RTL-ready.**
* Option values flow into cart, checkout, order emails and the admin order screen — each priced option shows its cost right on the cart line ("Gift wrap: Yes (+$5.00)") — and uploads become admin download links.
* Server-side prices are always authoritative — the browser preview can never change what gets charged.

== Installation ==

1. Make sure WooCommerce is installed and active.
2. Go to **Plugins → Add New**, search for "Alovio Product Options", install and activate.
3. Open **WooCommerce → Product Options** and create your first group — or start from a template.
4. Assign the group to all products, categories or specific products, hit **Save & publish**, and check the product page.

Upgrading from 1.x? Your per-product fields are migrated to option groups automatically — nothing to do.

== Frequently Asked Questions ==

= Is it really all free? =

Yes. As of 2.0 every feature — multi-condition logic, all field types, all pricing modes, file uploads, templates, import/export — ships in this plugin. There is no Pro version.

= Does this require WooCommerce? =

Yes. WooCommerce must be installed and active.

= Can I apply the same options to many products? =

Yes — that's the core of 2.0. Assign a group to all products, one or more categories (child categories included), or specific products. Multiple groups can apply to one product.

= Can each choice in a dropdown have a different price? =

Yes. In the builder's **Options** tab every choice has its own **Price** box — leave it empty to fall back to the field price. Works for dropdowns, radio buttons, button groups, and colour and image swatches, and the amount shows beside the choice on the product page.

= Can I charge based on a calculation? =

Yes. The formula pricing mode evaluates decimal-safe expressions over your number and quantity fields, e.g. `round({width} * {height} * 0.02, 2)`.

= Does the price follow product variations? =

Yes. The breakdown box tracks the selected variation's price, and percentage-mode options recalculate from it. The server prices from the variation too.

= Does it work with a currency switcher? =

Yes. Enter option prices in your store's currency. When a shopper switches currency, the option prices, the price breakdown and the cart follow the same rate as the product. Built in for WooPayments Multi-Currency, CURCY and FOX (WOOCS). Other switchers can pass their rate through the `clpo_currency_rate` filter.

= How do file uploads work? =

Files upload immediately on selection to a randomized, listing-protected folder after extension and real MIME checks, with a size cap and per-IP rate limiting. The cart shows the file names; the order stores an admin download link per file. Abandoned uploads are cleaned up automatically.

= Can customers upload more than one file? =

Yes — set **Max files** on the file field (up to 10). Customers see each uploaded file as a removable item, so they can delete or replace any file individually before adding to cart. Allowed formats out of the box: JPG, PNG, WEBP and PDF (filterable via `clpo_upload_extensions`).

= Is the plugin compatible with HPOS? =

Yes, fully.

= Can I move option groups between sites? =

Yes — export any group (or all of them) as JSON and import on another site. Imports arrive as drafts and are schema-checked with clear warnings.

== Privacy ==

**Update checks.** This plugin is distributed from alovio.org rather than the WordPress.org plugin directory, so it asks alovio.org for its updates. About twice a day WordPress sends one request to licenses.alovio.org carrying five things: the plugin slug, the version you are running, your site's domain, and the WordPress and PHP versions it runs on. Nothing else leaves your site — no personal data, no customer data, no content, and no licence key, because the free plugins have none.

We keep one record per site: the domain, the version, the WordPress and PHP versions, and when it was first and last seen. It exists so we know how many sites run the plugin and which versions are still in use, which is what tells us whether a release has reached people and which versions still need supporting — and so that raising the WordPress or PHP a release requires is a decision about real sites rather than a guess. It is never sold, never shared with anyone, and never used to contact you.

**More from Alovio.** The plugin adds a More from Alovio page that lists the other Alovio plugins. When an administrator opens it, it fetches that list from alovio.org (alovio.org/catalog.json) and keeps it for a day — or for an hour, if alovio.org did not answer. The request carries nothing about your site: no domain, no version, no data.

**Switching it off.** Add this to wp-config.php:

`define( 'ALOVIO_NO_UPDATE_CHECK', true );`

The plugin then sends nothing at all, and the More from Alovio page shows the list that shipped with the plugin. It also stops being told about new versions, so you would check alovio.org and install updates by hand.

== Screenshots ==

1. The Product Options hub — every option group with its status and assignment, one click from editing.
2. The full-screen builder: 18-type palette, live product preview with a preview-as-customer simulation bar, and the formula pricing editor.
3. Six starter templates — gift options, engraving, t-shirt designer, made-to-order, delivery date and donation.
4. The storefront: option cards light up as customers choose — price pills, colour swatches and a quantity stepper.
5. The live price breakdown — base price, each chosen option and the total, right above Add to cart.

== Changelog ==

= 2.8.1 =
* Fix: an option group's "Specific products" search now finds draft, pending, private and scheduled products too, each marked with its status, so you can set up a product's options before you publish it. Trashed products stay out.
* Fix: the products and categories a saved group applies to are listed by name when you open the group again, instead of as #12.
* Fix: with a currency switcher, option prices were shown unconverted on the product page ("+₹7.00" for a $7 option), and the cart converted the product's price twice, asking many times the right amount. Option prices, the price breakdown and the cart now follow the shopper's currency: WooPayments Multi-Currency, CURCY and FOX (WOOCS) are built in, others can use the new `clpo_currency_rate` filter.
* Brand: the new alovio candle mark in the builder and hub headers.
* More from Alovio: now also lists our WordPress themes (Hairiel, Naiella, Harmoonie), and shows the new mark.

= 2.8.0 =
* New: More from Alovio — the other Alovio plugins for WooCommerce and WordPress, on one page in wp-admin (under WooCommerce when one of ours lives there, else under the plugin's own menu): what is already on the site, one click to switch on what is installed but off, and what is not here yet. One page per site however many Alovio plugins you run; only administrators see it.

= 2.7.0 =

* The update check now also reports the WordPress and PHP version the site runs on, so a future release can raise what it requires knowing who that would actually affect. Nothing else was added, and the opt-out still switches all of it off. See the Privacy section.

= 2.6.1 =
* Update checks can now be switched off entirely with `define( 'ALOVIO_NO_UPDATE_CHECK', true );` in wp-config.php, and the new Privacy section above sets out exactly what an update check sends and what is kept.

= 2.6.0 =
* Alovio Product Options is now distributed from alovio.org, and this version updates itself from there: new releases appear on the Plugins → Updates screen as usual, with no key and nothing to sign up for. Nothing else about the plugin changed.

= 2.5.2 =
* Fix: a value picked in a conditional field could still follow the product into the cart after the rules had hidden that field — choose Double gauze and a colour, switch the fabric to Minky, and the cart listed the double-gauze colour as well. The price was never affected (hidden fields were already excluded from the total), but the extra line was confusing in the cart and, on a packing slip, described something the customer never ordered. Values belonging to hidden fields are now dropped as the item is added, so the cart, the order and the e-mails show only what the shopper could actually see. Thanks for the clear step-by-step report on the support forum.

= 2.5.1 =
* Fix: a required field that conditional logic had hidden could block Add to cart. Radio, button-group and swatch fields render one control per choice, and only the first one had its "required" flag cleared when the field was hidden — so the browser went on refusing to submit a form whose invalid control it could not show the customer (Firefox reports "An invalid form control with name='apo[…]' is not focusable"), and Add to cart silently did nothing. Every control inside a hidden field is now cleared, and a field that starts out hidden no longer ships the flag at all. Visible required fields are still enforced exactly as before. Thanks to the shop owner who reported it with step-by-step reproductions.

= 2.5.0 =
* NEW: **Swatch → product image**. Give a colour or image swatch its own product image, and when a shopper picks it the product gallery's main image switches to match — the classic "choose Red, see the red one" without needing variations. Set it per option in the swatch's Options tab. It drives the standard WooCommerce product gallery and quietly does nothing on themes that replace the gallery entirely, so it is safe to leave on.
* Tested up to WordPress 7.1.

= 2.4.1 =
* Fix: on some themes the labels of dropdown, radio, button, colour and image fields — and the text inside the options themselves — rendered noticeably larger than the fields beside them. Those elements are `<legend>` and `<label>` tags, which WooCommerce themes style directly, and the plugin's own rule was weaker in CSS specificity, so the theme won. All option text now follows one scale whatever the theme does. Thanks to the user who reported it with a screenshot.

= 2.4.0 =
* NEW: A "Donate" button in the builder header. It opens a short note explaining that the plugin is free and stays free — no paid tier, no locked field types — and offers a coffee or a review for anyone who wants to support it. It replaces the cross-promo link that used to sit in the header.
* Improve: every font size on the product page now scales with your theme. Help text, swatch captions, file names and error messages were fixed pixel sizes, so on a theme with a large base font (Twenty Twenty-Five uses 22px) a 12px description sat under a 22px label. Sizes are relative now, and text inputs, selects and file pickers match the surrounding text instead of the browser's ~13px default.
* Improve: the builder's own typography runs on one scale instead of twelve near-identical sizes (10, 10.5, 11, 11.5, 12, 12.5px…), so labels, hints and headings read as a hierarchy.
* Fix: the builder now sits flush against the admin menu and fills the screen. Its full-bleed rules were keyed to a CSS class the page never had, so the layout kept wp-admin's padding, showed the footer under a full-height app, and let admin notices push the whole builder down.
* Fix: the builder header no longer wraps its labels into two lines ("Save & / publish") on laptop screens. It stays one row and hides its least important items as space runs out.
* Fix: the text and number inputs in the builder's PREVIEW AS bar were styled for a light background and overflowed the dark chip holding them.

= 2.3.0 =
* NEW: Per-option pricing — each choice in a dropdown, radio, button group, colour or image swatch can charge its own amount (21x30 +399, 30x40 +499, 50x70 +799). Set it in the builder's Options tab.
* NEW: Option prices show beside each choice on the product page automatically ("50x70 (+$799.00)"), and the field's pill summarises the span ("+$399.00 – $799.00").
* Improve: option prices run through the field's pricing mode, so "10% Express / 20% Overnight" works exactly like flat amounts.
* Improve: a field that mixes priced and unpriced options now shows each option's real cost — an unpriced choice displays the field price it falls back to, and the summary pill spans both.
* Improve: the builder's field palette now uses one drawn icon set instead of a mix of emoji and typographic stand-ins, so it looks the same on every operating system.
* Developers: `clpo_option_price_suffix` filters the text appended to an option label (return an empty string to hide it).

= 2.2.0 =
* NEW: The cart and checkout now show each option's price on the line item as a price chip — "Gift wrap: Yes  +$5.00" — with per-unit, per-character, percentage and formula modes all resolving to their real amounts.
* NEW: Surcharge fields get their own cart row (e.g. "Board fee: +$48.00"), so the whole line price is explained — no more silent fees.
* Improve: the Block cart squeezed every option into one long slash-separated line; options now render one per line with bold labels — in the cart, checkout and mini-cart, styled like the product page's price pills.
* Both work on the classic and the Block (Store API) cart; disable via the `clpo_cart_option_prices` and `clpo_cart_option_styles` filters.

= 2.1.0 =
* NEW: Multi-file upload — file fields get a **Max files** setting (1–10); customers can upload several files to one field, shown as a list with a remove button per file.
* NEW: WEBP joins the default allowed upload formats (JPG, PNG, WEBP, PDF — still filterable via `clpo_upload_extensions`).
* Improve: single-file fields get the same removable file item, so a chosen file can be deleted or replaced before add to cart.
* Improve: every uploaded file gets its own download link in the order details and admin order screen.
* Fix: an inline "required" message could stick after the file finished uploading; validation now re-runs as soon as the field changes.
* Fix: the file picker could overflow its option card on themes without a global border-box reset.

= 2.0.1 =
* Fix: the selected option in a button group could render as white text on a white fill on some themes — selected buttons now show clearly.
* Fix: a field's group label (e.g. a swatch or button title) could sit outside its option card on themes that give fieldset legends a negative margin (such as Storefront); labels now align with the field.
* Fix: the description "?" toggle rendered on its own line instead of beside the field label.
* Improve: a single checkbox option is now a styled control that matches the swatch/button design, instead of a raw browser checkbox.

= 2.0.0 =
* Everything is free: the Pro gate is gone — multi-condition logic, colour swatches, date fields, per-unit and percentage pricing now ship in the plugin.
* NEW: Global option groups — build once, apply to all products, categories or specific products, with priorities.
* NEW: Full-screen builder hub (WooCommerce → Product Options) with a live product preview, preview-as-customer simulation, undo and ⌘S save.
* NEW field types: image swatch, button group, quantity stepper, file upload, email, phone, URL, time.
* NEW pricing modes: per-character and decimal-safe formula (`{width} * {height} * 0.85` with min/max/round).
* NEW: Live price breakdown box on the product page — itemized, currency-formatted, variation-aware.
* NEW: Six starter templates and JSON import/export for option groups.
* Storefront polish: prices on labels, help tooltips, character counters, inline validation, focus styles, RTL.
* 1.x per-product fields migrate to option groups automatically; carts survive the upgrade.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 2.8.1 =
Important if you use a currency switcher: the cart charged the wrong amount in other currencies. Also: assign option groups to draft products from the "Specific products" search.

= 2.4.1 =
Fixes option and choice-field text rendering larger than the fields around it on themes that style legend and label elements directly.

= 2.4.0 =
Storefront text now scales with your theme instead of sitting at fixed pixel sizes, so option cards look right on themes with a large base font. The builder gets a proper full-screen layout, a header that stays on one row, and a Donate button explaining that this plugin stays free.

= 2.3.0 =
Per-option pricing: every choice in a dropdown, radio, button group or swatch can now charge its own amount, shown beside the option and in the cart.

= 2.2.0 =
The cart now shows each option's price on the line item ("Gift wrap: Yes (+$5.00)") and lists surcharges explicitly — on both classic and Block carts.

= 2.1.0 =
Multi-file uploads (up to 10 per field, individually removable), WEBP upload support, per-file order download links, and two small storefront fixes.

= 2.0.1 =
Storefront polish fixes: the selected button option, group-label alignment, the description toggle position, and the single-checkbox style.

= 2.0.0 =
Major release: everything is now free — global option groups, 18 field types, formula pricing, live price breakdown. 1.x data migrates automatically.

== Development ==

This plugin is not obfuscated. The compiled assets in `build/` are generated from the human-readable source shipped in this package:

* `src/` — the admin hub/builder (React, via `@wordpress/scripts`), the product-page runtime and the shared formula engine, compiled to `build/hub.js` and `build/frontend.js`.
* `assets/css/` — stylesheet sources compiled into the bundles.
* `composer.json` — the PSR-4 autoload map for the `includes/` PHP classes.

To rebuild from source: `npm install && npm run build` (webpack via `@wordpress/scripts`; see `webpack.config.js`), and `composer install` for the PHP autoloader.
