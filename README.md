# SL Bank Pricing for WooCommerce

**Stable Tag:** 2.0.1
**Tested up to:** 7.0
**License:** GPLv2 or later

Special pricing, installment plans, direct bank transfer, and BNPL badges for Sri Lankan bank customers in WooCommerce.

## Description

With **SL Bank Pricing for WooCommerce**, store owners can:

- Show instant-payment discounts and installment plans for 14 major Sri Lankan banks (Bank of Ceylon, Commercial Bank, HNB, Sampath, Seylan, Nations Trust, People's Bank, DFCC, NDB, HSBC Sri Lanka, Pan Asia, Union Bank, Amana Bank, Cargills Bank), with an option to upload a custom logo per bank.
- Show informational "Pay in installments with Koko / Mintpay / Genie" badges alongside pricing.
- Display direct bank transfer (BACS) account details on cart/checkout, and let customers upload a payment slip on the order confirmation page.
- Export/import the full configuration as JSON to copy setup between sites or keep a backup.

The plugin integrates fully with WooCommerce's existing pricing and checkout systems and works with the latest version of WooCommerce.

## Screenshots

1. **Configure Installment and Instant Pricing**
   Admin view for setting up special pricing options for different Sri Lankan banks.

   ![Screenshot of settings panel](.wordpress-org/screenshot-1.png)

2. **Product Page View**
   Front-end view of the special pricing and installment options displayed to customers.

   ![Screenshot of product page](.wordpress-org/screenshot-2.png)

## Installation

1. **From the WordPress Dashboard**:

   - Navigate to **Plugins > Add New**.
   - Search for `SL Bank Pricing for WooCommerce`.
   - Click **Install Now**, and then **Activate**.

2. **Manual Installation**:
   - Download the plugin ZIP file from the WordPress plugin repository: https://wordpress.org/plugins/sl-bank-pricing-for-woocommerce/.
   - Upload the ZIP file via **Plugins > Add New > Upload Plugin** in your WordPress dashboard.
   - Activate the plugin.

## Configuration

Go to **WooCommerce > SL Bank Pricing**. Settings are organized into four tabs:

### General

- Enable pricing on product pages, enable instant-price display, set the customer-facing note.
- Turn on BNPL badges (Koko, Mintpay, Genie) — these are informational only; the plugin does not process BNPL payments.

### Banks & Installments

- Select which banks to offer, then configure per bank: up to four installment durations (6/12/24/36 months) with a surcharge each, an instant-payment discount, and an optional custom logo.

### Bank Transfer

- Enable the bank transfer panel shown on cart/checkout, and enter account name/number/branch per selected bank. This also enables the payment-slip upload form on the order confirmation page for direct bank transfer (BACS) orders.

### Advanced

- Choose whether settings are erased when the plugin is uninstalled.
- Export settings to a JSON file, or import a previously exported file.

## Frequently Asked Questions (FAQ)

### 1. How do I enable special pricing?

Go to **WooCommerce > SL Bank Pricing > General** and check "Show pricing for all products?".

### 2. Can I select multiple banks?

Yes, any combination of the 14 supported banks.

### 3. Does this plugin process payments?

No. Bank pricing, BNPL badges, and bank transfer details are all informational/display features. Actual payment processing is handled by WooCommerce's own payment gateways (e.g. the built-in Direct Bank Transfer / BACS gateway).

### 4. What happens to my settings when I update the plugin?

Existing settings are automatically migrated to the new format on activation — nothing is lost.

## Changelog

### 2.0.1

- Restored the plugin icon on the WordPress.org listing.
- Tested with WordPress 7.0.

### 2.0.0

- Redesigned settings page with a cleaner, tabbed layout.
- Expanded from 6 to 14 supported banks, with the option to upload a custom logo per bank.
- Added "Pay in installments with..." badges for Koko, Mintpay, and Genie.
- Added a direct bank transfer panel showing your account details on cart/checkout, plus a payment-slip upload on the order confirmation page.
- Added settings export/import so you can copy your setup to another site or keep a backup.
- Improved compatibility with the latest version of WooCommerce.
- Added an option to erase all plugin data when uninstalling.
- Fixed the installment "per month" label sometimes not matching the price shown above it.
- Your existing settings carry over automatically — no need to reconfigure after updating.

### 1.1.0

- Improved stability and compatibility with WordPress 6.9.
- Enhanced security and data validation throughout the plugin.
- Better error handling for edge cases.
- Minor performance improvements.

### 1.0.0

- Initial release.
