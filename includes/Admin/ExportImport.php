<?php

/**
 * Settings export/import.
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing\Admin;

use Minhaz\SlBankPricing\Support\Options;
use Minhaz\SlBankPricing\Support\Sanitizer;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Lets a store owner download the plugin's settings as JSON and re-import
 * them (e.g. to copy configuration to another site, or as a manual backup).
 */
class ExportImport
{
    public const EXPORT_ACTION = 'slbp_export_settings';
    public const IMPORT_ACTION = 'slbp_import_settings';

    public function handleExport(): void
    {
        if (! current_user_can('manage_options') || ! check_admin_referer(self::EXPORT_ACTION)) {
            wp_die(esc_html__('You do not have permission to do this.', 'sl-bank-pricing-for-woocommerce'));
        }

        $settings = Options::all();

        nocache_headers();
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="sl-bank-pricing-settings.json"');

        echo wp_json_encode($settings, JSON_PRETTY_PRINT);
        exit;
    }

    public function handleImport(): void
    {
        if (! current_user_can('manage_options') || ! check_admin_referer(self::IMPORT_ACTION)) {
            wp_die(esc_html__('You do not have permission to do this.', 'sl-bank-pricing-for-woocommerce'));
        }

        $redirectArgs = ['page' => 'sl-bank-pricing', 'tab' => 'advanced'];

        if (empty($_FILES['slbp_import_file']['tmp_name']) || UPLOAD_ERR_OK !== ($_FILES['slbp_import_file']['error'] ?? UPLOAD_ERR_NO_FILE)) {
            $this->redirectWithMessage($redirectArgs, 'error');
        }

        $contents = file_get_contents($_FILES['slbp_import_file']['tmp_name']);
        $decoded = is_string($contents) ? json_decode($contents, true) : null;

        if (! is_array($decoded)) {
            $this->redirectWithMessage($redirectArgs, 'error');
        }

        Options::update(Sanitizer::sanitizeSettings($decoded));

        $this->redirectWithMessage($redirectArgs, 'imported');
    }

    /**
     * @param array<string, string> $args Base redirect query args.
     */
    private function redirectWithMessage(array $args, string $status): void
    {
        $args['slbp_import'] = $status;

        wp_safe_redirect(add_query_arg($args, admin_url('admin.php')));
        exit;
    }
}
