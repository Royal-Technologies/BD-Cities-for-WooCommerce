# Changelog

## [26.12.24] - 2026-12-24
### Improved
- Updated About page to use the centralized Royal Hub Showcase client with 24h caching, offline fallback, live stats (`26+` plugins, `13+` Laravel suites), promo banner support, and updated brand hero layout.

All notable changes to **BD Cities for WooCommerce** will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project uses date-based versioning (`YY.MM.DD` with optional `.N` same-day patch increment).

## [26.12.18.4] - 2026-12-18

### Fixed
- **Block Checkout City Dropdown & District Switch Sync:** Closed the City / Area dropdown immediately after selecting an option, selected existing text on focus so typing replaces rather than appends, and deferred post-state-change City updates so React never reverts the newly selected District.
- **3-Level Mode City / Area Support:** Passed `threeLevelDistricts` and active cities to the frontend in `three_level` mode so expanded areas auto-fill cleanly and non-expanded districts retain full searchable City / Area dropdowns in both Classic and Block Checkout.

## [26.12.18.3] - 2026-12-18

### Changed
- **Immediate SweetAlert2 Saving Modal:** Clicking Save Settings or performing location save/update actions in `WooCommerce > BD Cities` now immediately displays a SweetAlert2 "Saving..." loading popup (`Swal.showLoading()`) while the AJAX request is in flight, transitioning smoothly into the success or error dialog.

## [26.12.18.2] - 2026-12-18

### Fixed
- **Save Settings Reliability:** Fixed locale-fragile admin asset hook checks so `admin.js` and `admin.css` always load on `WooCommerce > BD Cities`, added an empty-payload guard in `ajax_save_settings()`, prevented hidden fallback `action`/`nonce` collisions, and added an `admin-post` fallback handler (`bd_cities_save_settings_post`).
- **Block Checkout District Input Alignment:** Matched WooCommerce Blocks' active text input top/bottom padding and added high-specificity border/height rules so the District label and typed/selected District value no longer overlap vertically.

### Changed
- **Bundled Local SweetAlert2 Admin Alerts:** Bundled SweetAlert2 (`v11.22.2`) locally under `assets/lib/sweetalert2/` (no external CDN) and switched all admin saves, location updates, delete/reset confirmations, district rename prompts, and redirect notices (`bd_notice`) to SweetAlert2 modals.

## [26.12.18.1] - 2026-12-18

### Added
- **Searchable / Typeable District Combobox:** Added type-to-filter District / Zone selection across WooCommerce Block Checkout (2-Level, 3-Level, and Districts-Only modes), Classic Checkout / Cart Shipping Calculator / My Account (`Select2` / `SelectWoo`), and the WP Admin Location Manager (`WooCommerce > BD Cities`).
- **Keyboard Navigation:** Added `ArrowDown`, `ArrowUp`, `Enter`, and `Escape` keyboard support to Block Checkout District & City dropdowns as well as the WP Admin District combobox.

## [26.12.18] - 2026-12-18

### Changed
- **About & Guide Tab UI Redesign:** Replaced the plain list layout in `WooCommerce > BD Cities > Shipping Zone Guide & Docs` with a branded Royal Technologies developer hero card, interactive contact tiles (Address, Email, Phone, Website, GitHub), version/HPOS status highlights, numbered shipping zone guide steps, a quick GitHub "Check for Updates" action, and properly aligned emerald CTA buttons.

## [26.12.01] - 2026-12-01

### Added
- **Unified Bangladesh Plugin:** Merged District/City dropdown support and 3-Level WooCommerce Shipping Zone states into a single lightweight Bangladesh-only plugin.
- **WP Admin Location Manager (`WooCommerce > BD Cities`):** Added interactive tools to add single or bulk cities to any district, rename or hide/restore built-in areas, delete custom cities, and create custom districts/sub-zones.
- **5 Built-in Presets:** Included 65-Zone Dhaka Split (Dhaka City + Dhaka Outside detailed areas), Dhaka Combined Detailed Areas, Dhaka Local Areas, Dhaka 41 Metropolitan Thanas Only, and 64 Districts Only.
- **3-Level Shipping Zone Mode:** Configurable selective district expansion (`City, District` or `District - City`) with automatic order city synchronization.
- **Bangladesh Checkout Optimizations:** Country pre-select/lock (`BD`), Postcode optional/hidden toggle, customizable District/City labels & field priorities, and alphabetical sorting toggle.
- **Modern WooCommerce Integration:** Declared HPOS (`custom_order_tables`) and Block Checkout (`cart_checkout_blocks`) compatibility, added Block Checkout searchable city combobox, Cart Shipping Calculator support, My Account Edit Address support, and Admin Order Edit autocomplete.
- **Import / Export & Reset:** Added JSON backup export/import and safe reset tools.
- **GitHub Auto-Updater & Release Automation:** Added `BD_Cities_Updater` with `Update URI` isolation, `/releases/latest` fallback, folder normalization, manual Check for Updates link, `.github/workflows/release.yml`, and `bd-cities-for-woocommerce.json`.
- **Assets, i18n & Documentation:** Added custom 128x128 & 256x256 plugin icons, 772x250 & 1544x500 banners, `.pot` + `bn_BD` `.po`/`.mo` Bengali translations, and interactive `docs/index.html`.
