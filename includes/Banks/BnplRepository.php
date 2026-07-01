<?php

/**
 * Buy-now-pay-later provider repository.
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing\Banks;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Known Sri Lankan BNPL providers the plugin can show a badge for.
 */
class BnplRepository
{
    /**
     * @var BnplProvider[]|null
     */
    private static ?array $providers = null;

    /**
     * @return BnplProvider[]
     */
    public static function all(): array
    {
        if (null === self::$providers) {
            self::$providers = [
                new BnplProvider('koko', __('Koko', 'sl-bank-pricing-for-woocommerce')),
                new BnplProvider('mintpay', __('Mintpay', 'sl-bank-pricing-for-woocommerce')),
                new BnplProvider('genie', __('Genie', 'sl-bank-pricing-for-woocommerce')),
            ];
        }

        return self::$providers;
    }

    /**
     * @return string[]
     */
    public static function ids(): array
    {
        return array_map(static fn (BnplProvider $provider): string => $provider->id(), self::all());
    }

    public static function find(string $id): ?BnplProvider
    {
        foreach (self::all() as $provider) {
            if ($provider->id() === $id) {
                return $provider;
            }
        }

        return null;
    }
}
