<?php

/**
 * Uninstall handling.
 *
 * @package SlBankPricing
 */

if (! defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

require_once __DIR__ . '/vendor/autoload.php';

use Minhaz\SlBankPricing\Support\Options;

$settings = get_option(Options::OPTION_NAME, []);

if (is_array($settings) && ! empty($settings['erase_data_on_uninstall'])) {
    delete_option(Options::OPTION_NAME);
    delete_option('slbp_version');
}
