<?php
/**
 * Plugin Name:       SL Bank Pricing for WooCommerce
 * Plugin URI:        https://minhazimohamed.com/sl-bank-pricing-for-woocommerce/
 * Description:       Enhance your WooCommerce store with SL Bank Pricing for WooCommerce special pricing and installment plans for Sri Lankan bank customers. Boost sales with localized payment options tailored for Sri Lanka.
 * Version:           1.1.0
 * Requires at least: 5.2
 * Requires PHP:      7.2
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

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Define plugin constants
 */
if ( ! defined( 'SLBP_PLUGIN_FILE' ) ) {
	define( 'SLBP_PLUGIN_FILE', __FILE__ );
}

if ( ! defined( 'SLBP_PLUGIN_DIR' ) ) {
	define( 'SLBP_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'SLBP_PLUGIN_URL' ) ) {
	define( 'SLBP_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
}

/**
 * Load plugin classes
 */
require_once SLBP_PLUGIN_DIR . 'includes/class-plugin.php';

/**
 * Initialize the plugin
 *
 * @return void
 */
function slbp_init() {
	\Minhaz\SlBankPricing\Plugin::get_instance();
}

add_action( 'plugins_loaded', 'slbp_init' );
