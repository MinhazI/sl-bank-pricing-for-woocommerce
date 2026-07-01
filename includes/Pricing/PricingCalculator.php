<?php

/**
 * Pricing math.
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing\Pricing;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Pure pricing calculations, kept free of WordPress escaping/rendering so
 * they're simple to reason about and test in isolation.
 */
class PricingCalculator
{
    /**
     * Price after an instant-payment discount percentage is applied.
     */
    public static function instantPrice(float $regularPrice, float $discountPercent): float
    {
        return $regularPrice - ($regularPrice * ($discountPercent / 100));
    }

    /**
     * Per-month price for an installment plan: the regular price plus a
     * surcharge percentage, divided evenly across the plan duration.
     */
    public static function installmentMonthlyPrice(float $regularPrice, float $surchargePercent, int $months): float
    {
        if ($months <= 0) {
            return $regularPrice + ($regularPrice * ($surchargePercent / 100));
        }

        $totalPrice = $regularPrice + ($regularPrice * ($surchargePercent / 100));

        return $totalPrice / $months;
    }

    /**
     * Given a bank's installment configuration, pick the longest *enabled*
     * duration and return its details. Returns null if none are enabled.
     *
     * @param array<int, array{enabled: bool, surcharge: float}> $installments Duration (months) => details.
     * @return array{months: int, surcharge: float}|null
     */
    public static function longestEnabledInstallment(array $installments): ?array
    {
        $enabled = array_filter(
            $installments,
            static fn (array $details): bool => ! empty($details['enabled'])
        );

        if (empty($enabled)) {
            return null;
        }

        $months = max(array_keys($enabled));

        return [
            'months' => (int) $months,
            'surcharge' => (float) ($enabled[$months]['surcharge'] ?? 0),
        ];
    }
}
