<?php

/**
 * Banks settings tab.
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing\Admin\Tabs;

use Minhaz\SlBankPricing\Banks\Bank;
use Minhaz\SlBankPricing\Banks\BankRepository;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Bank selection plus per-bank instant discount, installment plans, and
 * an optional custom logo upload (falls back to a bundled photo, then an
 * initials badge, if none is set).
 */
class BanksTab
{
    private const INSTALLMENT_DURATIONS = [6, 12, 24, 36];

    public static function id(): string
    {
        return 'banks';
    }

    public static function label(): string
    {
        return __('Banks & Installments', 'sl-bank-pricing-for-woocommerce');
    }

    /**
     * @param array<string, mixed> $settings Current settings.
     */
    public static function render(array $settings): void
    {
        $selectedBanks = $settings['selected_banks'];
        $paymentOptions = $settings['payment_options'];
        $bankLogos = $settings['bank_logos'];

        ?>
        <h2><?php esc_html_e('Select Banks', 'sl-bank-pricing-for-woocommerce'); ?></h2>
        <p class="description">
            <?php esc_html_e(
                'Choose which banks to offer pricing for. Save your changes, then configure each bank\'s installment plans and discount below.',
                'sl-bank-pricing-for-woocommerce'
            ); ?>
        </p>
        <ul class="slbp-bank-checklist">
            <?php foreach (BankRepository::all() as $bank) : ?>
                <li class="slbp-bank-checklist__item">
                    <label>
                        <input
                            type="checkbox"
                            name="slbp_settings[selected_banks][]"
                            value="<?php echo esc_attr($bank->id()); ?>"
                            <?php checked(in_array($bank->id(), $selectedBanks, true)); ?>
                        />
                        <?php echo esc_html($bank->label()); ?>
                    </label>
                </li>
            <?php endforeach; ?>
        </ul>

        <?php if (empty($selectedBanks)) : ?>
            <p><?php esc_html_e('No banks selected yet. Select and save above to configure pricing.', 'sl-bank-pricing-for-woocommerce'); ?></p>
        <?php else : ?>
            <h2><?php esc_html_e('Configure Pricing Per Bank', 'sl-bank-pricing-for-woocommerce'); ?></h2>
            <div class="slbp-bank-cards">
                <?php
                foreach ($selectedBanks as $bankId) {
                    $bank = BankRepository::find($bankId);

                    if ($bank) {
                        self::renderBankCard($bank, $paymentOptions[$bankId] ?? [], $bankLogos[$bankId] ?? '');
                    }
                }
                ?>
            </div>
            <p class="description">
                <?php esc_html_e(
                    'Disclosure: bank logos are trademarks of their respective owners, used here solely to identify available payment options.',
                    'sl-bank-pricing-for-woocommerce'
                ); ?>
            </p>
        <?php endif; ?>
        <?php
    }

    /**
     * @param array<string, mixed> $bankSettings Payment options for this bank.
     * @param string                $logoUrl      Custom uploaded logo URL, if any.
     */
    private static function renderBankCard(Bank $bank, array $bankSettings, string $logoUrl): void
    {
        $installments = $bankSettings['installment'] ?? [];
        $instant = $bankSettings['instant'] ?? 0;
        ?>
        <div class="slbp-bank-card">
            <div class="slbp-bank-card__header">
                <div class="slbp-bank-card__logo-preview">
                    <?php if ($logoUrl) : ?>
                        <img src="<?php echo esc_url($logoUrl); ?>" alt="<?php echo esc_attr($bank->label()); ?>" />
                    <?php else : ?>
                        <span class="slbp-bank-card__logo-fallback"><?php echo esc_html($bank->initials()); ?></span>
                    <?php endif; ?>
                </div>
                <h3 class="slbp-bank-card__name"><?php echo esc_html($bank->label()); ?></h3>
            </div>

            <p>
                <button
                    type="button"
                    class="button slbp-logo-upload"
                    data-target="#slbp-logo-<?php echo esc_attr($bank->id()); ?>"
                >
                    <?php esc_html_e('Upload custom logo', 'sl-bank-pricing-for-woocommerce'); ?>
                </button>
                <input
                    type="hidden"
                    id="slbp-logo-<?php echo esc_attr($bank->id()); ?>"
                    name="slbp_settings[bank_logos][<?php echo esc_attr($bank->id()); ?>]"
                    value="<?php echo esc_attr($logoUrl); ?>"
                    class="slbp-logo-upload__value"
                />
            </p>

            <h4><?php esc_html_e('Installment Plans', 'sl-bank-pricing-for-woocommerce'); ?></h4>
            <?php foreach (self::INSTALLMENT_DURATIONS as $months) :
                $enabled = ! empty($installments[$months]['enabled']);
                $surcharge = $installments[$months]['surcharge'] ?? '';
                ?>
                <div class="slbp-bank-card__installment">
                    <label>
                        <input
                            type="checkbox"
                            name="slbp_settings[payment_options][<?php echo esc_attr($bank->id()); ?>][installment][<?php echo esc_attr((string) $months); ?>][enabled]"
                            value="1"
                            <?php checked($enabled); ?>
                        />
                        <?php
                        echo esc_html(
                            sprintf(
                                /* translators: %d: number of months */
                                __('%d-month plan', 'sl-bank-pricing-for-woocommerce'),
                                $months
                            )
                        );
                        ?>
                    </label>
                    <label class="slbp-bank-card__surcharge">
                        <?php esc_html_e('Surcharge', 'sl-bank-pricing-for-woocommerce'); ?>
                        <input
                            type="number"
                            step="0.1"
                            min="0"
                            max="100"
                            name="slbp_settings[payment_options][<?php echo esc_attr($bank->id()); ?>][installment][<?php echo esc_attr((string) $months); ?>][surcharge]"
                            value="<?php echo esc_attr((string) $surcharge); ?>"
                        /> %
                    </label>
                </div>
            <?php endforeach; ?>

            <h4><?php esc_html_e('Instant Payment Discount', 'sl-bank-pricing-for-woocommerce'); ?></h4>
            <label>
                <input
                    type="number"
                    step="0.1"
                    min="0"
                    max="100"
                    name="slbp_settings[payment_options][<?php echo esc_attr($bank->id()); ?>][instant]"
                    value="<?php echo esc_attr((string) $instant); ?>"
                /> %
                <span class="description">
                    <?php esc_html_e('Set to 0 to hide instant pricing for this bank.', 'sl-bank-pricing-for-woocommerce'); ?>
                </span>
            </label>
        </div>
        <?php
    }
}
