<?php

/**
 * WooCommerce High-Performance Order Storage compatibility.
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing\Compatibility;

use Automattic\WooCommerce\Utilities\FeaturesUtil;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Declares compatibility with WooCommerce's custom order tables (HPOS).
 * The plugin only ever touches order meta through the CRUD API
 * ($order->update_meta_data()/save()), never raw postmeta, so it's safe
 * either way order storage is configured.
 */
class Hpos
{
    public static function declareCompatibility(string $pluginFile): void
    {
        add_action('before_woocommerce_init', static function () use ($pluginFile): void {
            if (class_exists(FeaturesUtil::class)) {
                FeaturesUtil::declare_compatibility('custom_order_tables', $pluginFile, true);
            }
        });
    }
}
