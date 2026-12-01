# Changelog

All notable changes to **BD Cities for WooCommerce** will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project uses date-based versioning (`YY.MM.DD` with optional `.N` same-day patch increment).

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
