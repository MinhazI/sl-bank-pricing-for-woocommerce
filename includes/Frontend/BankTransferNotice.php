<?php

/**
 * Bank transfer account details notice.
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing\Frontend;

use Minhaz\SlBankPricing\Banks\BankRepository;
use Minhaz\SlBankPricing\Support\Options;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Shows the configured bank transfer account details on the cart and
 * checkout pages when the feature is enabled. Deliberately not gated on
 * "BACS gateway currently selected" — with the block-based checkout there's
 * no reliable server-side hook to detect the selected gateway before the
 * page renders, so the panel is shown whenever the store has bank transfer
 * details configured, the same way the rest of this plugin's pricing
 * notices work.
 */
class BankTransferNotice
{
    public function render(): void
    {
        $bankTransfer = Options::get('bank_transfer', ['enabled' => false, 'accounts' => []]);

        if (empty($bankTransfer['enabled']) || empty($bankTransfer['accounts'])) {
            return;
        }

        echo '<div class="slbp-bank-transfer">';
        echo '<h4 class="slbp-bank-transfer__title">' .
            esc_html__('Direct Bank Transfer Details', 'sl-bank-pricing-for-woocommerce') . '</h4>';
        echo '<p class="slbp-bank-transfer__intro">' . esc_html__(
            'You can pay by transferring the order total to any of the accounts below, '
            . 'then upload your payment slip on the order confirmation page.',
            'sl-bank-pricing-for-woocommerce'
        ) . '</p>';

        echo '<ul class="slbp-bank-transfer__list">';

        foreach ($bankTransfer['accounts'] as $bankId => $account) {
            $bank = BankRepository::find($bankId);

            if (! $bank) {
                continue;
            }

            echo '<li class="slbp-bank-transfer__account">';
            echo '<p class="slbp-bank-transfer__account-bank">' . esc_html($bank->label()) . '</p>';
            echo '<dl class="slbp-bank-transfer__account-details">';

            if (! empty($account['account_name'])) {
                echo '<dt>' . esc_html__('Account Name', 'sl-bank-pricing-for-woocommerce') . '</dt>';
                echo '<dd>' . esc_html($account['account_name']) . '</dd>';
            }

            if (! empty($account['account_number'])) {
                echo '<dt>' . esc_html__('Account Number', 'sl-bank-pricing-for-woocommerce') . '</dt>';
                echo '<dd>' . esc_html($account['account_number']) . '</dd>';
            }

            if (! empty($account['branch'])) {
                echo '<dt>' . esc_html__('Branch', 'sl-bank-pricing-for-woocommerce') . '</dt>';
                echo '<dd>' . esc_html($account['branch']) . '</dd>';
            }

            echo '</dl>';
            echo '</li>';
        }

        echo '</ul>';
        echo '</div>';
    }
}
