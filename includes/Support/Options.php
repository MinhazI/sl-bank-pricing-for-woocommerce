<?php

/**
 * Consolidated settings storage.
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing\Support;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Reads and writes the single `slbp_settings` option that backs the whole
 * plugin. Replaces the six separate options the 1.x line used to scatter
 * across wp_options.
 */
class Options
{
    public const OPTION_NAME = 'slbp_settings';

    /**
     * Return the full settings array, merged with defaults.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        $stored = get_option(self::OPTION_NAME, []);

        if (! is_array($stored)) {
            $stored = [];
        }

        return self::mergeWithDefaults($stored);
    }

    /**
     * Return a single top-level settings key.
     *
     * @param string $key     Settings key.
     * @param mixed  $default Fallback if the key is missing.
     * @return mixed
     */
    public static function get(string $key, $default = null)
    {
        $all = self::all();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    /**
     * Persist the full settings array.
     *
     * @param array<string, mixed> $settings Settings to store.
     * @return bool
     */
    public static function update(array $settings): bool
    {
        return update_option(self::OPTION_NAME, self::mergeWithDefaults($settings));
    }

    /**
     * Default shape of the settings array.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'enable_special_pricing' => false,
            'show_instant_prices' => false,
            'front_end_message' => __(
                'Please contact us before placing an order if you want to use the special prices listed here.',
                'sl-bank-pricing-for-woocommerce'
            ),
            'selected_banks' => [],
            'payment_options' => [],
            'bank_logos' => [],
            'bnpl_providers' => [],
            'bank_transfer' => [
                'enabled' => false,
                'accounts' => [],
            ],
            'erase_data_on_uninstall' => false,
        ];
    }

    /**
     * Deep-merge stored settings on top of the defaults so new keys added
     * in later versions always have a sane fallback.
     *
     * @param array<string, mixed> $stored Settings as read from the database.
     * @return array<string, mixed>
     */
    private static function mergeWithDefaults(array $stored): array
    {
        $defaults = self::defaults();
        $merged = array_merge($defaults, $stored);

        $merged['bank_transfer'] = array_merge(
            $defaults['bank_transfer'],
            is_array($stored['bank_transfer'] ?? null) ? $stored['bank_transfer'] : []
        );

        return $merged;
    }
}
