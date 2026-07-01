<?php

/**
 * Settings registration.
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing\Admin;

use Minhaz\SlBankPricing\Support\Options;
use Minhaz\SlBankPricing\Support\Sanitizer;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Registers the single consolidated `slbp_settings` option with the
 * Settings API. The settings page renders its own tabbed markup rather than
 * using add_settings_section()/add_settings_field(), but still goes through
 * options.php so nonce handling and the sanitize callback are standard WP.
 */
class SettingsRegistrar
{
    public const OPTION_GROUP = 'slbp_settings_group';

    public function register(): void
    {
        register_setting(self::OPTION_GROUP, Options::OPTION_NAME, [
            'type' => 'array',
            'sanitize_callback' => [Sanitizer::class, 'sanitizeSettings'],
            'default' => Options::defaults(),
        ]);
    }
}
