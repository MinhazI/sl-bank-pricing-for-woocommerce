<?php

/**
 * Activation handling.
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing;

use Minhaz\SlBankPricing\Support\Options;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Runs on plugin activation.
 */
class Activator
{
    public static function activate(string $pluginFile): void
    {
        if (! class_exists('WooCommerce')) {
            deactivate_plugins(plugin_basename($pluginFile));

            wp_die(
                esc_html__(
                    'SL Bank Pricing for WooCommerce plugin requires WooCommerce to be installed and activated. '
                    . 'Please install and activate WooCommerce first',
                    'sl-bank-pricing-for-woocommerce'
                )
            );
        }

        if (false === get_option(Options::OPTION_NAME, false)) {
            Options::update(Options::defaults());
        }
    }
}
