<?php

/**
 * Bank repository.
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing\Banks;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Single source of truth for the Sri Lankan banks the plugin supports.
 * Previously this list was duplicated in three places in the settings page.
 */
class BankRepository
{
    /**
     * @var Bank[]|null
     */
    private static ?array $banks = null;

    /**
     * @return Bank[]
     */
    public static function all(): array
    {
        if (null === self::$banks) {
            self::$banks = self::build();
        }

        return self::$banks;
    }

    /**
     * @return string[]
     */
    public static function ids(): array
    {
        return array_map(static fn (Bank $bank): string => $bank->id(), self::all());
    }

    public static function find(string $id): ?Bank
    {
        foreach (self::all() as $bank) {
            if ($bank->id() === $id) {
                return $bank;
            }
        }

        return null;
    }

    /**
     * @return Bank[]
     */
    private static function build(): array
    {
        return [
            new Bank('bank-of-ceylon', __('Bank of Ceylon', 'sl-bank-pricing-for-woocommerce'), 'bank-of-ceylon.jpg'),
            new Bank('commercial-bank', __('Commercial Bank', 'sl-bank-pricing-for-woocommerce'), 'commercial-bank.jpg'),
            new Bank(
                'hatton-national-bank',
                __('Hatton National Bank', 'sl-bank-pricing-for-woocommerce'),
                'hatton-national-bank.jpg'
            ),
            new Bank(
                'nations-trust-bank',
                __('Nations Trust Bank', 'sl-bank-pricing-for-woocommerce'),
                'nations-trust-bank.jpg'
            ),
            new Bank('sampath-bank', __('Sampath Bank', 'sl-bank-pricing-for-woocommerce'), 'sampath-bank.jpg'),
            new Bank('seylan-bank', __('Seylan Bank', 'sl-bank-pricing-for-woocommerce'), 'seylan-bank.jpg'),
            new Bank('peoples-bank', __("People's Bank", 'sl-bank-pricing-for-woocommerce')),
            new Bank('dfcc-bank', __('DFCC Bank', 'sl-bank-pricing-for-woocommerce')),
            new Bank('ndb-bank', __('NDB Bank', 'sl-bank-pricing-for-woocommerce')),
            new Bank('hsbc-sri-lanka', __('HSBC Sri Lanka', 'sl-bank-pricing-for-woocommerce')),
            new Bank('pan-asia-bank', __('Pan Asia Bank', 'sl-bank-pricing-for-woocommerce')),
            new Bank('union-bank', __('Union Bank', 'sl-bank-pricing-for-woocommerce')),
            new Bank('amana-bank', __('Amana Bank', 'sl-bank-pricing-for-woocommerce')),
            new Bank('cargills-bank', __('Cargills Bank', 'sl-bank-pricing-for-woocommerce')),
        ];
    }
}
