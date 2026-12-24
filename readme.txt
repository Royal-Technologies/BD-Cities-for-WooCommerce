=== BD Cities for WooCommerce ===
Contributors: royaltechbd, royaltechnologies
Donate link: https://www.royaltechbd.com/
Tags: woocommerce, bangladesh, cities, districts, shipping zones, thana, checkout
Requires at least: 5.8
Tested up to: 7.1
Requires PHP: 7.4
WC requires at least: 6.0
WC tested up to: 11.3
Stable tag: 26.12.24
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Custom Bangladesh districts, searchable cities/thanas, user-managed custom areas, and 3-level WooCommerce shipping zones. 100% Free & Open Source.

== Description ==

**BD Cities for WooCommerce** is a **100% Free and Open Source** Bangladesh location and shipping zone manager built by **Royal Technologies** for WooCommerce stores in Bangladesh.

It unifies searchable District → City/Thana dropdowns with 3-Level Shipping Zone states (`Area, District`), plus a built-in WordPress Admin Location Manager so store owners can add, bulk-import, rename, or hide cities and custom sub-zones without editing any code.

= Key Features =

* **Bangladesh Only, Lightweight & Fast** — Ships clean, deduplicated datasets covering all 64 districts and 1,150+ courier-ready cities, thanas, and areas across Bangladesh.
* **WP Admin Custom City & District Manager** — Add single or bulk cities to any district, rename built-in or custom areas, hide unused locations, or create custom districts/sub-zones directly from **WooCommerce → BD Cities**.
* **2-Level Mode (District → City Dropdown)** — Replaces the plain checkout City text input with a searchable Select2/SelectWoo dropdown (Classic Checkout, Cart Shipping Calculator, My Account Edit Address, plus React-safe searchable dropdown on WooCommerce Block Checkout).
* **3-Level Mode (Area-Level Shipping Zones)** — Outputs `City, District` directly inside WooCommerce States so you can assign separate delivery fees per thana or upazila (e.g., Mirpur vs Savar vs Gazipur) using native WooCommerce Shipping Zones. Select which districts expand so the dropdown stays fast.
* **5 Built-in Bangladesh Presets** — Switch between *65 Zones: Dhaka City + Dhaka Outside (Detailed Areas)*, *64 Districts: Dhaka Combined Detailed Areas*, *64 Districts: Dhaka Local Areas*, *64 Districts: Dhaka Metropolitan Thanas Only*, or *64 Districts Only (Standard City Text Input)*.
* **Bangladesh Checkout Optimization** — Pre-select or lock country to Bangladesh, make Postcode/ZIP optional or hidden, customize District/City field labels and priorities.
* **Import / Export Backup** — Export or import settings and custom cities as JSON.
* **HPOS & Block Checkout Compatible** — Declares full support for WooCommerce High-Performance Order Storage (`custom_order_tables`) and Cart/Checkout Blocks (`cart_checkout_blocks`), plus Admin Order Edit autocomplete.
* **GitHub Auto-Updates** — Receives automatic plugin updates directly from `Royal-Technologies/BD-Cities-for-WooCommerce`.
* **English & Bengali (bn_BD) Ready** — Standard English interface with included Bengali (`bn_BD`) gettext translation.

= About Developer =

**Royal Technologies**
D - 408, Housing Estate, Kushtia -7000
Email: info@royaltechbd.com
Website: https://www.royaltechbd.com
Phone: 01552333272

== Installation ==

1. Download `bd-cities-for-woocommerce.zip` from GitHub Releases and upload it via **WordPress Admin → Plugins → Add New → Upload Plugin**, or copy the `bd-cities-for-woocommerce` folder into `/wp-content/plugins/`.
2. Activate the plugin from the **Plugins** menu.
3. Open **WooCommerce → BD Cities** to manage custom cities, select a Bangladesh preset, or enable 3-Level Shipping Zone mode.
4. Configure your delivery rates under **WooCommerce → Settings → Shipping → Shipping zones**.

== Frequently Asked Questions ==

= Is BD Cities for WooCommerce free? =

Yes! It is 100% free and open-source under GPLv2 or later.

= How can I add my own cities or areas? =

Go to **WooCommerce → BD Cities → Cities & Districts**, choose your district, and use **Add City** or **Bulk Add Multiple Cities**. Your additions are stored safely in the WordPress database and persist across plugin updates.

= How do I charge different shipping rates for Inside Dhaka vs Outside Dhaka or per Upazila? =

For Dhaka City vs Outside Dhaka, keep the default **65 Zones: Dhaka City + Dhaka Outside** preset and add separate WooCommerce Shipping Zones for `Dhaka City` and `Dhaka Outside`. For per-area or per-thana rates, switch to **3-Level Mode** under **Mode & Checkout Settings**.

= How do GitHub updates work? =

The plugin checks `https://github.com/Royal-Technologies/BD-Cities-for-WooCommerce` for new releases and surfaces one-click and automatic updates directly inside WordPress Admin → Plugins.

== Screenshots ==

1. Cities & Districts Manager for adding, renaming, hiding, and bulk-importing custom areas.
2. Mode & Checkout Settings with 2-Level / 3-Level selector and Bangladesh presets.
3. Classic & Block Checkout with searchable District and City/Area selection.

== Changelog ==

= 26.12.24 =
* Improvement: Updated About page to use the centralized Royal Hub Showcase client with 24h caching, offline fallback, live stats (26+ plugins, 13+ Laravel suites), promo banner support, and updated brand hero layout.

= 26.12.18.4 =
* Fix: Closed the Block Checkout City / Area dropdown immediately after clicking or pressing Enter on an item, and prevented a stale React state revert when changing District while a City is already entered.
* Fix: Enabled full searchable City / Area dropdown suggestions for non-expanded districts and clean City auto-fill for expanded areas in 3-Level Mode across both Classic and Block Checkout.

= 26.12.18.3 =
* Enhancement: Added an immediate SweetAlert2 "Saving..." loading popup whenever clicking Save Settings or performing location save/update actions in `WooCommerce > BD Cities`, transitioning smoothly into the Saved/Error confirmation modal.

= 26.12.18.2 =
* Fix: Fixed Save Settings reliability with locale-independent admin asset loading, empty-payload validation, button loading state, and an `admin-post` fallback handler.
* Enhancement: Switched all admin save actions, delete/reset confirmations, district rename prompts, and JSON import notices in `WooCommerce > BD Cities` to bundled local SweetAlert2 dialogs (no external CDN).
* Fix: Fixed vertical label/text overlap and theme border overrides on the WooCommerce Block Checkout searchable District input to match the City/Area field alignment.

= 26.12.18.1 =
* Feature: Made District / Zone selection searchable and typeable in WooCommerce Block Checkout, Classic Checkout / Cart Shipping Calculator, and the WP Admin Location Manager (`WooCommerce > BD Cities`), matching the searchable City experience.
* Enhancement: Added keyboard navigation (`ArrowUp`, `ArrowDown`, `Enter`, `Escape`) to Block Checkout District & City dropdowns and the WP Admin District combobox.

= 26.12.18 =
* Enhancement: Redesigned the Shipping Zone Guide & About Royal Technologies admin page (`WooCommerce > BD Cities`) with a branded developer hero card, interactive contact tiles, HPOS/Blocks status badges, quick GitHub update check button, and aligned emerald action buttons.

= 26.12.01 =
* Feature: Initial unified release merging Bangladesh District/City dropdowns with 3-Level Shipping Zones into a single Bangladesh-only plugin.
* Feature: Added WP Admin Location Manager (`WooCommerce > BD Cities`) to add single/bulk cities, rename or hide built-in cities, delete custom cities, and create custom districts/sub-zones.
* Feature: Added 5 built-in Bangladesh presets (65-Zone Dhaka Split, Dhaka Combined Detailed, Dhaka Local, Dhaka 41 Thanas Only, and 64 Districts Only).
* Feature: Added 3-Level Mode with selective district expansion, format customization, and automatic city field synchronization.
* Feature: Added Bangladesh checkout optimizations (Country pre-select/lock, Postcode optional/hidden, custom field labels & priorities) and JSON Import/Export backup.
* Feature: Added WooCommerce HPOS compatibility, Block Checkout searchable combobox support, Admin Order Edit autocomplete, Bengali (`bn_BD`) localization, interactive documentation (`docs/index.html`), and GitHub auto-updater.

== Upgrade Notice ==

= 26.12.01 =
Initial unified release of BD Cities for WooCommerce with custom city management, 5 Bangladesh presets, 3-Level Shipping Zones, HPOS & Block Checkout support, and GitHub auto-updates.
