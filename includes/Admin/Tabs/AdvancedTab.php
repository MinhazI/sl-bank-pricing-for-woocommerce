<?php

/**
 * Advanced settings tab.
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing\Admin\Tabs;

use Minhaz\SlBankPricing\Admin\ExportImport;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Uninstall behavior plus settings export/import.
 */
class AdvancedTab
{
    public static function id(): string
    {
        return 'advanced';
    }

    public static function label(): string
    {
        return __('Advanced', 'sl-bank-pricing-for-woocommerce');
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
                    <label for="slbp-erase-data">
                        <?php esc_html_e('Erase all data on uninstall', 'sl-bank-pricing-for-woocommerce'); ?>
                    </label>
                </th>
                <td>
                    <input
                        type="checkbox"
                        id="slbp-erase-data"
                        name="slbp_settings[erase_data_on_uninstall]"
                        value="1"
                        <?php checked(! empty($settings['erase_data_on_uninstall'])); ?>
                    />
                    <p class="description">
                        <?php esc_html_e(
                            'When checked, deleting this plugin also deletes its settings. Leave unchecked to keep your configuration if you reinstall later.',
                            'sl-bank-pricing-for-woocommerce'
                        ); ?>
                    </p>
                </td>
            </tr>
        </table>
        <?php
    }

    /**
     * Export/import lives outside the main settings form since it posts to
     * admin-post.php rather than options.php.
     *
     * @param array<string, mixed> $settings Current settings.
     */
    public static function renderExportImport(array $settings): void
    {
        ?>
        <h2><?php esc_html_e('Export / Import Settings', 'sl-bank-pricing-for-woocommerce'); ?></h2>
        <p class="description">
            <?php esc_html_e(
                'Copy your bank pricing configuration to another site, or keep a backup before making changes.',
                'sl-bank-pricing-for-woocommerce'
            ); ?>
        </p>
        <p>
            <a
                class="button"
                href="<?php echo esc_url(wp_nonce_url(
                    admin_url('admin-post.php?action=' . ExportImport::EXPORT_ACTION),
                    ExportImport::EXPORT_ACTION
                )); ?>"
            >
                <?php esc_html_e('Download settings (JSON)', 'sl-bank-pricing-for-woocommerce'); ?>
            </a>
        </p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" enctype="multipart/form-data">
            <input type="hidden" name="action" value="<?php echo esc_attr(ExportImport::IMPORT_ACTION); ?>" />
            <?php wp_nonce_field(ExportImport::IMPORT_ACTION); ?>
            <input type="file" name="slbp_import_file" accept="application/json" required />
            <?php submit_button(__('Import settings', 'sl-bank-pricing-for-woocommerce'), 'secondary', 'submit', false); ?>
        </form>
        <?php
    }
}
