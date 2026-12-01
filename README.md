# BD Cities for WooCommerce

![BD Cities for WooCommerce Banner](https://raw.githubusercontent.com/Royal-Technologies/BD-Cities-for-WooCommerce/main/assets/images/banner-1544x500.jpg)

**BD Cities for WooCommerce** is a **100% Free & Open-Source** WordPress/WooCommerce plugin exclusively built for **Bangladesh e-commerce stores**.

It combines searchable Bangladesh **District → City / Thana / Area** dropdowns, **3-Level WooCommerce Shipping Zones (`Area, District`)**, and a full **WordPress Admin Custom Location Manager**—allowing store owners to add, bulk-import, rename, or hide cities in any district directly from WordPress without touching code.

---

## Key Features

- **Bangladesh Only & Lightweight:** Clean, deduplicated dataset covering all 64 districts and 1,150+ courier-ready cities, thanas, and delivery zones.
- **WP Admin Custom City & District Manager:**
  - Add single custom cities or bulk-add comma/newline-separated areas to any district.
  - Inline rename or hide/restore any built-in city.
  - Create custom districts or shipping sub-zones (e.g., *Dhaka Sub-Area*, *Chattogram Metro*).
- **Two Modes in One Plugin:**
  - **2-Level Mode:** District (`State`) dropdown + searchable Select2/SelectWoo `City / Area` dropdown.
  - **3-Level Mode:** Outputs `City, District` directly inside WooCommerce States so you can assign exact shipping rates per thana/upazila in native WooCommerce Shipping Zones (with selective district expansion so dropdowns stay fast).
- **5 Built-in Bangladesh Presets:**
  1. 65 Zones: Dhaka City + Dhaka Outside (Detailed Areas)
  2. 64 Districts: Dhaka Combined Detailed Areas
  3. 64 Districts: Dhaka Local Areas
  4. 64 Districts: Dhaka Metropolitan Thanas Only (41 DMP Thanas)
  5. 64 Districts Only (Standard City Text Input)
- **Bangladesh Checkout Optimizations:** Pre-select or lock country to Bangladesh (`BD`), make Postcode/ZIP optional or hidden, and customize field labels and priorities.
- **Modern WooCommerce Ready:** Compatible with **HPOS** (`custom_order_tables`), **WooCommerce Block Checkout**, **Classic Checkout**, **Cart Shipping Calculator**, **My Account Edit Address**, and **Admin Order Edit** screens.
- **Portable JSON Backup:** Export and import your custom cities, districts, and plugin settings in one click.
- **Automatic GitHub Updates:** Receives updates directly inside WordPress Admin from this GitHub repository.
- **English & Bengali (`bn_BD`) Included:** Standard English interface with full Bengali translation files in `languages/`.

---

## Installation

1. Download the latest `bd-cities-for-woocommerce.zip` from [GitHub Releases](https://github.com/Royal-Technologies/BD-Cities-for-WooCommerce/releases/latest).
2. In WordPress Admin, go to **Plugins → Add New → Upload Plugin**, choose the zip file, and click **Install Now**.
3. Activate **BD Cities for WooCommerce**.
4. Open **WooCommerce → BD Cities** to manage custom cities, switch modes, or configure checkout options.

---

## Shipping Zone Quick Setup

- **Dhaka City vs Outside Dhaka (2-Level Mode):** Keep the default `65 Zones: Dhaka City + Dhaka Outside` preset, then add Shipping Zones in **WooCommerce → Settings → Shipping** targeting `Dhaka City, Bangladesh` and `Dhaka Outside, Bangladesh`.
- **Area / Upazila-Wise Shipping Rates (3-Level Mode):** Open **WooCommerce → BD Cities → Mode & Checkout Settings**, select **3-Level Mode**, choose which districts to expand (e.g., `Dhaka City`, `Dhaka Outside`), and assign individual areas inside **WooCommerce Shipping Zones**.

---

## Developer & Support

**Royal Technologies**  
D - 408, Housing Estate, Kushtia -7000  
Email: [info@royaltechbd.com](mailto:info@royaltechbd.com)  
Website: [https://www.royaltechbd.com](https://www.royaltechbd.com)  
Phone: `01552333272`

---

## License

Licensed under the **GPLv2 or later** ([LICENSE](https://www.gnu.org/licenses/gpl-2.0.html)).
