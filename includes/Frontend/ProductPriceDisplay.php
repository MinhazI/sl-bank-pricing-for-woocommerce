<?php

/**
 * Product page bank pricing display.
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing\Frontend;

use Minhaz\SlBankPricing\Banks\Bank;
use Minhaz\SlBankPricing\Banks\BankRepository;
use Minhaz\SlBankPricing\Banks\BnplRepository;
use Minhaz\SlBankPricing\Pricing\PricingCalculator;
use Minhaz\SlBankPricing\Support\Options;
use WC_Product;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Renders the bank-specific instant/installment pricing block on the
 * product page, plus any enabled BNPL badges.
 */
class ProductPriceDisplay
{
    private string $pluginFile;

    public function __construct(string $pluginFile)
    {
        $this->pluginFile = $pluginFile;
    }

    public function render(): void
    {
        $settings = Options::all();

        if (empty($settings['enable_special_pricing'])) {
            return;
        }

        $product = wc_get_product(get_the_ID());

        if (! $product instanceof WC_Product || $product->get_price() === '') {
            return;
        }

        $productPrice = (float) $product->get_price();
        $paymentOptions = $settings['payment_options'];

        if (empty($paymentOptions) && empty(array_filter($settings['bnpl_providers']))) {
            return;
        }

        $pluginUrl = plugin_dir_url($this->pluginFile);

        echo '<div class="slbp-pricing">';
        echo '<h4 class="slbp-pricing__title">' .
            esc_html__('Bank-Specific Pricing Options', 'sl-bank-pricing-for-woocommerce') .
            '</h4>';

        if (! empty($settings['front_end_message'])) {
            echo '<p class="slbp-pricing__message">' . wp_kses_post($settings['front_end_message']) . '</p>';
        }

        $this->renderBnplBadges($settings['bnpl_providers']);

        if (! empty($settings['show_instant_prices'])) {
            $this->renderInstantPricing($paymentOptions, $productPrice, $settings['bank_logos'], $pluginUrl);
        }

        $this->renderInstallmentPricing($paymentOptions, $productPrice, $settings['bank_logos'], $pluginUrl);

        echo '</div>';
    }

    /**
     * @param array<string, array{enabled: bool, label: string, link: string}> $providers Provider settings.
     */
    private function renderBnplBadges(array $providers): void
    {
        $enabled = array_filter($providers, static fn (array $provider): bool => ! empty($provider['enabled']));

        if (empty($enabled)) {
            return;
        }

        echo '<ul class="slbp-pricing__bnpl-list">';

        foreach ($enabled as $providerId => $settings) {
            $catalogProvider = BnplRepository::find($providerId);

            if (! $catalogProvider) {
                continue;
            }

            $label = $settings['label'] !== '' ? $settings['label'] : $catalogProvider->defaultLabel();

            echo '<li class="slbp-pricing__bnpl-badge">';

            if (! empty($settings['link'])) {
                echo '<a class="slbp-pricing__bnpl-badge-link" href="' . esc_url($settings['link']) .
                    '" target="_blank" rel="noopener noreferrer">';
            }

            echo esc_html(
                sprintf(
                    /* translators: %s: BNPL provider name, e.g. "Koko" */
                    __('Pay in installments with %s', 'sl-bank-pricing-for-woocommerce'),
                    $label
                )
            );

            if (! empty($settings['link'])) {
                echo '</a>';
            }

            echo '</li>';
        }

        echo '</ul>';
    }

    /**
     * @param array<string, array<string, mixed>> $paymentOptions Bank id => pricing config.
     * @param array<string, string>                $bankLogos      Bank id => custom logo URL.
     */
    private function renderInstantPricing(
        array $paymentOptions,
        float $productPrice,
        array $bankLogos,
        string $pluginUrl
    ): void {
        if ($productPrice <= 0) {
            return;
        }

        $cards = '';

        foreach ($paymentOptions as $bankId => $bankSettings) {
            $discount = (float) ($bankSettings['instant'] ?? 0);

            if ($discount <= 0) {
                continue;
            }

            $bank = BankRepository::find($bankId);

            if (! $bank) {
                continue;
            }

            $discountedPrice = PricingCalculator::instantPrice($productPrice, $discount);

            $cards .= $this->instantCardMarkup($bank, $discount, $discountedPrice, $bankLogos, $pluginUrl);
        }

        if ('' === $cards) {
            return;
        }

        echo '<div class="slbp-pricing__section">';
        echo '<h5 class="slbp-pricing__subtitle">' .
            esc_html__('Instant Payment Discounts', 'sl-bank-pricing-for-woocommerce') . '</h5>';
        echo '<div class="slbp-pricing__instant-list">' . $cards . '</div>';
        echo '</div>';
    }

    /**
     * @param array<string, string> $bankLogos Bank id => custom logo URL.
     */
    private function instantCardMarkup(
        Bank $bank,
        float $discount,
        float $discountedPrice,
        array $bankLogos,
        string $pluginUrl
    ): string {
        ob_start();
        ?>
        <div class="slbp-pricing__instant-card">
            <p class="slbp-pricing__instant-card-badge">
                <?php echo esc_html(number_format_i18n($discount, 1) . '% off'); ?>
            </p>
            <?php $this->renderBankLogo($bank, $bankLogos, $pluginUrl, 'slbp-pricing__instant-card-logo'); ?>
            <p class="slbp-pricing__instant-card-price">
                <b><?php echo wp_kses_post(wc_price($discountedPrice)); ?></b>
            </p>
        </div>
        <?php
        return (string) ob_get_clean();
    }

    /**
     * @param array<string, array<string, mixed>> $paymentOptions Bank id => pricing config.
     * @param array<string, string>                $bankLogos      Bank id => custom logo URL.
     */
    private function renderInstallmentPricing(
        array $paymentOptions,
        float $productPrice,
        array $bankLogos,
        string $pluginUrl
    ): void {
        if ($productPrice <= 0) {
            return;
        }

        $cards = '';

        foreach ($paymentOptions as $bankId => $bankSettings) {
            $installments = $bankSettings['installment'] ?? [];

            if (! is_array($installments)) {
                continue;
            }

            $best = PricingCalculator::longestEnabledInstallment($installments);

            if (null === $best) {
                continue;
            }

            $bank = BankRepository::find($bankId);

            if (! $bank) {
                continue;
            }

            $monthlyPrice = PricingCalculator::installmentMonthlyPrice(
                $productPrice,
                $best['surcharge'],
                $best['months']
            );

            $cards .= $this->installmentCardMarkup($bank, $monthlyPrice, $best['months'], $bankLogos, $pluginUrl);
        }

        if ('' === $cards) {
            return;
        }

        echo '<div class="slbp-pricing__section">';
        echo '<h5 class="slbp-pricing__subtitle">' .
            esc_html__('Bank Installment Plans', 'sl-bank-pricing-for-woocommerce') . '</h5>';
        echo '<div class="slbp-pricing__installment-list">' . $cards . '</div>';
        echo '</div>';
    }

    /**
     * @param array<string, string> $bankLogos Bank id => custom logo URL.
     */
    private function installmentCardMarkup(
        Bank $bank,
        float $monthlyPrice,
        int $months,
        array $bankLogos,
        string $pluginUrl
    ): string {
        ob_start();
        ?>
        <div class="slbp-pricing__installment-card">
            <?php $this->renderBankLogo($bank, $bankLogos, $pluginUrl, 'slbp-pricing__installment-card-logo'); ?>
            <p class="slbp-pricing__installment-card-price">
                <b><?php echo wp_kses_post(wc_price($monthlyPrice)); ?></b>
                <br />
                <span class="slbp-pricing__installment-card-term">
                    <?php
                    echo esc_html(
                        sprintf(
                            /* translators: %d: number of months */
                            _n(
                                'per month for %d month',
                                'per month for %d months',
                                $months,
                                'sl-bank-pricing-for-woocommerce'
                            ),
                            $months
                        )
                    );
                    ?>
                </span>
            </p>
        </div>
        <?php
        return (string) ob_get_clean();
    }

    /**
     * @param array<string, string> $bankLogos Bank id => custom logo URL.
     */
    private function renderBankLogo(Bank $bank, array $bankLogos, string $pluginUrl, string $class): void
    {
        $logoUrl = $bank->logoUrl($bankLogos, $pluginUrl);
        ?>
        <div class="<?php echo esc_attr($class); ?>">
            <?php if ($logoUrl) : ?>
                <img src="<?php echo esc_url($logoUrl); ?>" alt="<?php echo esc_attr($bank->label()); ?>" />
            <?php else : ?>
                <span class="slbp-pricing__logo-fallback"><?php echo esc_html($bank->initials()); ?></span>
            <?php endif; ?>
        </div>
        <?php
    }
}
