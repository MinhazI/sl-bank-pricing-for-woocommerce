<?php

/**
 * Legacy settings migration.
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing;

use Minhaz\SlBankPricing\Banks\BankRepository;
use Minhaz\SlBankPricing\Support\Options;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Carries settings from the pre-2.0 individual options
 * (slbp_enable_special_pricing, slbp_selected_banks, slbp_payment_options,
 * slbp_show_instant_prices, slbp_front_end_message) and the unused
 * slbp_plugin_options row into the single `slbp_settings` option. Runs once,
 * gated on the stored plugin version, so existing installs keep their
 * configuration after updating.
 */
class Migrator
{
    private const VERSION_OPTION = 'slbp_version';

    private const LEGACY_OPTIONS = [
        'slbp_enable_special_pricing',
        'slbp_selected_banks',
        'slbp_payment_options',
        'slbp_show_instant_prices',
        'slbp_front_end_message',
        'slbp_plugin_options',
    ];

    public static function maybeRun(string $currentVersion): void
    {
        $storedVersion = get_option(self::VERSION_OPTION, '');

        if (version_compare($storedVersion, '2.0.0', '>=')) {
            return;
        }

        self::migrateLegacyOptions();

        update_option(self::VERSION_OPTION, $currentVersion);
    }

    private static function migrateLegacyOptions(): void
    {
        $legacySelectedBanks = get_option('slbp_selected_banks', null);
        $legacyPaymentOptions = get_option('slbp_payment_options', null);

        // Pre-2.0 stored banks by display label (e.g. "Bank of Ceylon");
        // settings now key everything by a stable id (e.g. "bank-of-ceylon").
        $labelToId = [];

        foreach (BankRepository::all() as $bank) {
            $labelToId[$bank->label()] = $bank->id();
        }

        $settings = Options::defaults();

        if (null !== get_option('slbp_enable_special_pricing', null)) {
            $settings['enable_special_pricing'] = (bool) get_option('slbp_enable_special_pricing');
        }

        if (null !== get_option('slbp_show_instant_prices', null)) {
            $settings['show_instant_prices'] = (bool) get_option('slbp_show_instant_prices');
        }

        $legacyMessage = get_option('slbp_front_end_message', null);
        if (null !== $legacyMessage && '' !== $legacyMessage) {
            $settings['front_end_message'] = (string) $legacyMessage;
        }

        if (is_array($legacySelectedBanks)) {
            $settings['selected_banks'] = array_values(array_filter(array_map(
                static fn ($label) => $labelToId[$label] ?? null,
                $legacySelectedBanks
            )));
        }

        if (is_array($legacyPaymentOptions)) {
            $migratedPaymentOptions = [];

            foreach ($legacyPaymentOptions as $label => $bankSettings) {
                $bankId = $labelToId[$label] ?? null;

                if (null === $bankId || ! is_array($bankSettings)) {
                    continue;
                }

                $migratedPaymentOptions[$bankId] = $bankSettings;
            }

            $settings['payment_options'] = $migratedPaymentOptions;
        }

        // Only write the consolidated option if there was anything to carry
        // over, so a brand-new install still gets untouched defaults.
        $hadLegacyData = false;

        foreach (self::LEGACY_OPTIONS as $legacyOption) {
            if (false !== get_option($legacyOption, false)) {
                $hadLegacyData = true;
                break;
            }
        }

        if ($hadLegacyData) {
            Options::update($settings);
        }

        foreach (self::LEGACY_OPTIONS as $legacyOption) {
            delete_option($legacyOption);
        }
    }
}
