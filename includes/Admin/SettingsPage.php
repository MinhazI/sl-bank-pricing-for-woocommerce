<?php

/**
 * Settings page shell.
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing\Admin;

use Minhaz\SlBankPricing\Admin\Tabs\AdvancedTab;
use Minhaz\SlBankPricing\Admin\Tabs\BankTransferTab;
use Minhaz\SlBankPricing\Admin\Tabs\BanksTab;
use Minhaz\SlBankPricing\Admin\Tabs\GeneralTab;
use Minhaz\SlBankPricing\Support\Options;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Renders the `WooCommerce > SL Bank Pricing` admin page. All four tabs are
 * rendered into the DOM at once (toggled with CSS/JS) rather than being
 * separate forms, so a single `options.php` submission always carries every
 * field regardless of which tab is currently visible — switching tabs can
 * never silently wipe out another tab's saved values.
 */
class SettingsPage
{
    /**
     * @return array<int, class-string>
     */
    private function tabs(): array
    {
        return [GeneralTab::class, BanksTab::class, BankTransferTab::class, AdvancedTab::class];
    }

    public function addMenu(): void
    {
        add_submenu_page(
            'woocommerce',
            __('SL Bank Pricing for WooCommerce', 'sl-bank-pricing-for-woocommerce'),
            __('SL Bank Pricing', 'sl-bank-pricing-for-woocommerce'),
            'manage_options',
            'sl-bank-pricing',
            [$this, 'render']
        );
    }

    public function render(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'sl-bank-pricing-for-woocommerce'));
        }

        $settings = Options::all();
        $activeTab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : GeneralTab::id();
        $importStatus = isset($_GET['slbp_import']) ? sanitize_key(wp_unslash($_GET['slbp_import'])) : '';

        ?>
        <div class="wrap slbp-settings">
            <h1><?php esc_html_e('SL Bank Pricing for WooCommerce', 'sl-bank-pricing-for-woocommerce'); ?></h1>
            <?php settings_errors(); ?>

            <?php if ('imported' === $importStatus) : ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e('Settings imported successfully.', 'sl-bank-pricing-for-woocommerce'); ?></p>
                </div>
            <?php elseif ('error' === $importStatus) : ?>
                <div class="notice notice-error is-dismissible">
                    <p><?php esc_html_e('Could not import that file. Please check it\'s a valid export.', 'sl-bank-pricing-for-woocommerce'); ?></p>
                </div>
            <?php endif; ?>

            <h2 class="nav-tab-wrapper slbp-settings__nav">
                <?php foreach ($this->tabs() as $tabClass) : ?>
                    <a
                        href="<?php echo esc_url(add_query_arg(['page' => 'sl-bank-pricing', 'tab' => $tabClass::id()], admin_url('admin.php'))); ?>"
                        class="nav-tab <?php echo $activeTab === $tabClass::id() ? 'nav-tab-active' : ''; ?>"
                        data-tab="<?php echo esc_attr($tabClass::id()); ?>"
                    >
                        <?php echo esc_html($tabClass::label()); ?>
                    </a>
                <?php endforeach; ?>
            </h2>

            <form method="post" action="options.php">
                <?php settings_fields(SettingsRegistrar::OPTION_GROUP); ?>

                <?php foreach ($this->tabs() as $tabClass) : ?>
                    <div
                        class="slbp-settings__tab-panel"
                        data-tab="<?php echo esc_attr($tabClass::id()); ?>"
                        <?php echo $activeTab === $tabClass::id() ? '' : 'style="display:none"'; ?>
                    >
                        <?php $tabClass::render($settings); ?>
                    </div>
                <?php endforeach; ?>

                <?php submit_button(); ?>
            </form>

            <div
                class="slbp-settings__tab-panel"
                data-tab="<?php echo esc_attr(AdvancedTab::id()); ?>"
                <?php echo $activeTab === AdvancedTab::id() ? '' : 'style="display:none"'; ?>
            >
                <?php AdvancedTab::renderExportImport($settings); ?>
            </div>
        </div>
        <?php
    }
}
