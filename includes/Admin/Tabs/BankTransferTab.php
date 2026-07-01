<?php

/**
 * Bank transfer settings tab.
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing\Admin\Tabs;

use Minhaz\SlBankPricing\Banks\BankRepository;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Direct bank transfer account details, shown on cart/checkout, plus the
 * payment-slip-upload flow on the thank-you page.
 */
class BankTransferTab
{
    public static function id(): string
    {
        return 'bank-transfer';
    }

    public static function label(): string
    {
        return __('Bank Transfer', 'sl-bank-pricing-for-woocommerce');
    }

    /**
     * @param array<string, mixed> $settings Current settings.
     */
    public static function render(array $settings): void
    {
        $bankTransfer = $settings['bank_transfer'];
        $selectedBanks = $settings['selected_banks'];
        ?>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row">
                    <label for="slbp-bank-transfer-enabled">
                        <?php esc_html_e('Show bank transfer details at checkout', 'sl-bank-pricing-for-woocommerce'); ?>
                    </label>
                </th>
                <td>
                    <input
                        type="checkbox"
                        id="slbp-bank-transfer-enabled"
                        name="slbp_settings[bank_transfer][enabled]"
                        value="1"
                        <?php checked(! empty($bankTransfer['enabled'])); ?>
                    />
                    <p class="description">
                        <?php esc_html_e(
                            'Also enables the payment-slip upload form on the order confirmation page for direct bank transfer (BACS) orders.',
                            'sl-bank-pricing-for-woocommerce'
                        ); ?>
                    </p>
                </td>
            </tr>
        </table>

        <?php if (empty($selectedBanks)) : ?>
            <p>
                <?php esc_html_e(
                    'Select at least one bank on the Banks & Installments tab first.',
                    'sl-bank-pricing-for-woocommerce'
                ); ?>
            </p>
            <?php return; ?>
        <?php endif; ?>

        <h2><?php esc_html_e('Account Details', 'sl-bank-pricing-for-woocommerce'); ?></h2>
        <table class="form-table" role="presentation">
            <?php
            foreach ($selectedBanks as $bankId) {
                $bank = BankRepository::find($bankId);

                if (! $bank) {
                    continue;
                }

                $account = $bankTransfer['accounts'][$bankId] ?? [
                    'account_name' => '',
                    'account_number' => '',
                    'branch' => '',
                ];
                ?>
                <tr>
                    <th scope="row"><?php echo esc_html($bank->label()); ?></th>
                    <td>
                        <p>
                            <label>
                                <?php esc_html_e('Account Name', 'sl-bank-pricing-for-woocommerce'); ?>
                                <input
                                    type="text"
                                    class="regular-text"
                                    name="slbp_settings[bank_transfer][accounts][<?php echo esc_attr($bankId); ?>][account_name]"
                                    value="<?php echo esc_attr($account['account_name']); ?>"
                                />
                            </label>
                        </p>
                        <p>
                            <label>
                                <?php esc_html_e('Account Number', 'sl-bank-pricing-for-woocommerce'); ?>
                                <input
                                    type="text"
                                    class="regular-text"
                                    name="slbp_settings[bank_transfer][accounts][<?php echo esc_attr($bankId); ?>][account_number]"
                                    value="<?php echo esc_attr($account['account_number']); ?>"
                                />
                            </label>
                        </p>
                        <p>
                            <label>
                                <?php esc_html_e('Branch', 'sl-bank-pricing-for-woocommerce'); ?>
                                <input
                                    type="text"
                                    class="regular-text"
                                    name="slbp_settings[bank_transfer][accounts][<?php echo esc_attr($bankId); ?>][branch]"
                                    value="<?php echo esc_attr($account['branch']); ?>"
                                />
                            </label>
                        </p>
                    </td>
                </tr>
                <?php
            }
            ?>
        </table>
        <?php
    }
}
