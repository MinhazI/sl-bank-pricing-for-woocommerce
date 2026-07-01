<?php

/**
 * Plugin Name:       SL Bank Pricing for WooCommerce
 * Plugin URI:        https://minhazimohamed.com/sl-bank-pricing-for-woocommerce/
 * Description:       Special pricing, installment plans, bank transfer & BNPL badges for Sri Lankan bank customers.
 * Version:           2.0.0
 * Requires at least: 5.9
 * Requires PHP:      7.4
 * Author:            Minhaz Irphan Mohamed
 * Author URI:        https://minhazimohamed.com/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sl-bank-pricing-for-woocommerce
 * Domain Path:       /languages
 * Requires Plugins:  woocommerce
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing;

if (! defined('ABSPATH')) {
    exit;
}

if (! defined('SLBP_VERSION')) {
    define('SLBP_VERSION', '2.0.0');
}

require_once __DIR__ . '/vendor/autoload.php';

register_activation_hook(__FILE__, static function (): void {
    Activator::activate(__FILE__);
});

add_action('plugins_loaded', static function (): void {
    Plugin::instance(__FILE__)->run();
});
