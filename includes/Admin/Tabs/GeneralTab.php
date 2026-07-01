<?php

/**
 * General settings tab.
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing\Admin\Tabs;

use Minhaz\SlBankPricing\Banks\BnplRepository;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Enable/display toggles, the customer-facing note, and BNPL badges.
 */
class GeneralTab
{
    public static function id(): string
    {
        return 'general';
    }

    public static function label(): string
    {
        return __('General', 'sl-bank-pricing-for-woocommerce');
    }

    /**
     * @param array<string, mixed> $settings Current settings.
     */
    public static function render(array $settings): void
    {
        ?>
        <table class="form-table" role="presentation">
            <tr>
                <th scope="row">
                    <label for="slbp-enable-special-pricing">
                        <?php esc_html_e('Show pricing for all products?', 'sl-bank-pricing-for-woocommerce'); ?>
                    </label>
                </th>
                <td>
                    <input
                        type="checkbox"
                        id="slbp-enable-special-pricing"
                        name="slbp_settings[enable_special_pricing]"
                        value="1"
                        <?php checked(! empty($settings['enable_special_pricing'])); ?>
                    />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="slbp-show-instant-prices">
                        <?php esc_html_e('Show instant pricing for all products?', 'sl-bank-pricing-for-woocommerce'); ?>
                    </label>
                </th>
                <td>
                    <input
                        type="checkbox"
                        id="slbp-show-instant-prices"
                        name="slbp_settings[show_instant_prices]"
                        value="1"
                        <?php checked(! empty($settings['show_instant_prices'])); ?>
                    />
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="slbp-front-end-message">
                        <?php esc_html_e('Message to customers', 'sl-bank-pricing-for-woocommerce'); ?>
                    </label>
                </th>
                <td>
                    <textarea
                        id="slbp-front-end-message"
                        name="slbp_settings[front_end_message]"
                        rows="3"
                        class="large-text"
                    ><?php echo esc_textarea($settings['front_end_message']); ?></textarea>
                    <p class="description">
                        <?php esc_html_e(
                            'Shown under the pricing block on the product page, e.g. "Please contact us on 077 123 4567 before ordering to use these prices."',
                            'sl-bank-pricing-for-woocommerce'
                        ); ?>
                    </p>
                </td>
            </tr>
        </table>

        <h2><?php esc_html_e('Buy Now, Pay Later Badges', 'sl-bank-pricing-for-woocommerce'); ?></h2>
        <p class="description">
            <?php esc_html_e(
                'Informational badges only — this plugin does not process BNPL payments or integrate with any provider\'s checkout. Each provider still needs its own WooCommerce payment gateway plugin if you want to accept it at checkout.',
                'sl-bank-pricing-for-woocommerce'
            ); ?>
        </p>
        <table class="form-table" role="presentation">
            <?php foreach (BnplRepository::all() as $provider) :
                $providerSettings = $settings['bnpl_providers'][$provider->id()] ?? [
                    'enabled' => false,
                    'label' => '',
                    'link' => '',
                ];
                ?>
                <tr>
                    <th scope="row"><?php echo esc_html($provider->defaultLabel()); ?></th>
                    <td class="slbp-bnpl-field-group">
                        <label>
                            <input
                                type="checkbox"
                                name="slbp_settings[bnpl_providers][<?php echo esc_attr($provider->id()); ?>][enabled]"
                                value="1"
                                <?php checked(! empty($providerSettings['enabled'])); ?>
                            />
                            <?php esc_html_e('Show badge', 'sl-bank-pricing-for-woocommerce'); ?>
                        </label>
                        <p>
                            <label>
                                <?php esc_html_e('Badge label', 'sl-bank-pricing-for-woocommerce'); ?>
                                <input
                                    type="text"
                                    class="regular-text"
                                    name="slbp_settings[bnpl_providers][<?php echo esc_attr($provider->id()); ?>][label]"
                                    value="<?php echo esc_attr($providerSettings['label']); ?>"
                                    placeholder="<?php echo esc_attr($provider->defaultLabel()); ?>"
                                />
                            </label>
                        </p>
                        <p>
                            <label>
                                <?php esc_html_e('Optional link (learn more)', 'sl-bank-pricing-for-woocommerce'); ?>
                                <input
                                    type="url"
                                    class="regular-text"
                                    name="slbp_settings[bnpl_providers][<?php echo esc_attr($provider->id()); ?>][link]"
                                    value="<?php echo esc_attr($providerSettings['link']); ?>"
                                    placeholder="https://"
                                />
                            </label>
                        </p>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>
        <?php
    }
}
