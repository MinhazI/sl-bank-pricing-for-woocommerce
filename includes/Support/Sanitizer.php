<?php

/**
 * Settings sanitization.
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing\Support;

use Minhaz\SlBankPricing\Banks\BankRepository;
use Minhaz\SlBankPricing\Banks\BnplRepository;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Pure sanitization helpers for the `slbp_settings` array. Kept free of
 * WordPress form-rendering concerns so each rule can be reasoned about (and
 * unit tested) on its own.
 */
class Sanitizer
{
    /**
     * Sanitize the raw $_POST payload from the settings form into the
     * canonical settings shape.
     *
     * @param array<string, mixed> $input Raw posted values.
     * @return array<string, mixed>
     */
    public static function sanitizeSettings(array $input): array
    {
        return [
            'enable_special_pricing' => ! empty($input['enable_special_pricing']),
            'show_instant_prices' => ! empty($input['show_instant_prices']),
            'front_end_message' => wp_kses_post($input['front_end_message'] ?? ''),
            'selected_banks' => self::sanitizeSelectedBanks($input['selected_banks'] ?? []),
            'payment_options' => self::sanitizePaymentOptions($input['payment_options'] ?? []),
            'bank_logos' => self::sanitizeBankLogos($input['bank_logos'] ?? []),
            'bnpl_providers' => self::sanitizeBnplProviders($input['bnpl_providers'] ?? []),
            'bank_transfer' => self::sanitizeBankTransfer($input['bank_transfer'] ?? []),
            'erase_data_on_uninstall' => ! empty($input['erase_data_on_uninstall']),
        ];
    }

    /**
     * @param mixed $input Raw selected bank ids.
     * @return string[]
     */
    public static function sanitizeSelectedBanks($input): array
    {
        if (! is_array($input)) {
            return [];
        }

        $validIds = BankRepository::ids();

        return array_values(array_intersect(array_map('sanitize_key', $input), $validIds));
    }

    /**
     * @param mixed $input Raw payment options keyed by bank id.
     * @return array<string, array<string, mixed>>
     */
    public static function sanitizePaymentOptions($input): array
    {
        if (! is_array($input)) {
            return [];
        }

        $validIds = array_flip(BankRepository::ids());
        $sanitized = [];

        foreach ($input as $bankId => $values) {
            $bankId = sanitize_key($bankId);

            if (! isset($validIds[$bankId]) || ! is_array($values)) {
                continue;
            }

            $sanitized[$bankId] = [
                'instant' => self::clampPercentage($values['instant'] ?? 0),
                'installment' => self::sanitizeInstallments($values['installment'] ?? []),
            ];
        }

        return $sanitized;
    }

    /**
     * @param mixed $input Raw installment rows keyed by duration in months.
     * @return array<int, array{enabled: bool, surcharge: float}>
     */
    private static function sanitizeInstallments($input): array
    {
        if (! is_array($input)) {
            return [];
        }

        $sanitized = [];

        foreach ($input as $months => $details) {
            $months = absint($months);

            if ($months <= 0 || ! is_array($details)) {
                continue;
            }

            $sanitized[$months] = [
                'enabled' => ! empty($details['enabled']),
                'surcharge' => self::clampPercentage($details['surcharge'] ?? 0),
            ];
        }

        return $sanitized;
    }

    /**
     * @param mixed $input Raw bank id => attachment URL map.
     * @return array<string, string>
     */
    public static function sanitizeBankLogos($input): array
    {
        if (! is_array($input)) {
            return [];
        }

        $validIds = array_flip(BankRepository::ids());
        $sanitized = [];

        foreach ($input as $bankId => $url) {
            $bankId = sanitize_key($bankId);

            if (! isset($validIds[$bankId]) || empty($url)) {
                continue;
            }

            $sanitized[$bankId] = esc_url_raw((string) $url);
        }

        return $sanitized;
    }

    /**
     * @param mixed $input Raw BNPL provider settings keyed by provider id.
     * @return array<string, array{enabled: bool, label: string, link: string}>
     */
    public static function sanitizeBnplProviders($input): array
    {
        if (! is_array($input)) {
            return [];
        }

        $validIds = array_flip(BnplRepository::ids());
        $sanitized = [];

        foreach ($input as $providerId => $values) {
            $providerId = sanitize_key($providerId);

            if (! isset($validIds[$providerId]) || ! is_array($values)) {
                continue;
            }

            $sanitized[$providerId] = [
                'enabled' => ! empty($values['enabled']),
                'label' => sanitize_text_field($values['label'] ?? ''),
                'link' => esc_url_raw($values['link'] ?? ''),
            ];
        }

        return $sanitized;
    }

    /**
     * @param mixed $input Raw bank transfer settings.
     * @return array{enabled: bool, accounts: array<string, array<string, string>>}
     */
    public static function sanitizeBankTransfer($input): array
    {
        if (! is_array($input)) {
            return ['enabled' => false, 'accounts' => []];
        }

        $validIds = array_flip(BankRepository::ids());
        $accounts = [];

        if (is_array($input['accounts'] ?? null)) {
            foreach ($input['accounts'] as $bankId => $account) {
                $bankId = sanitize_key($bankId);

                if (! isset($validIds[$bankId]) || ! is_array($account)) {
                    continue;
                }

                $accountName = sanitize_text_field($account['account_name'] ?? '');
                $accountNumber = sanitize_text_field($account['account_number'] ?? '');
                $branch = sanitize_text_field($account['branch'] ?? '');

                if ('' === $accountName && '' === $accountNumber && '' === $branch) {
                    continue;
                }

                $accounts[$bankId] = [
                    'account_name' => $accountName,
                    'account_number' => $accountNumber,
                    'branch' => $branch,
                ];
            }
        }

        return [
            'enabled' => ! empty($input['enabled']),
            'accounts' => $accounts,
        ];
    }

    /**
     * Clamp a percentage-ish value to the 0-100 range.
     *
     * @param mixed $value Raw value.
     * @return float
     */
    private static function clampPercentage($value): float
    {
        return (float) min(100, max(0, (float) $value));
    }
}
