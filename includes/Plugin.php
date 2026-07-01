<?php

/**
 * Plugin bootstrap.
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing;

use Minhaz\SlBankPricing\Admin\Assets as AdminAssets;
use Minhaz\SlBankPricing\Admin\ExportImport;
use Minhaz\SlBankPricing\Admin\SettingsPage;
use Minhaz\SlBankPricing\Admin\SettingsRegistrar;
use Minhaz\SlBankPricing\Compatibility\Hpos;
use Minhaz\SlBankPricing\Frontend\Assets as FrontendAssets;
use Minhaz\SlBankPricing\Frontend\BankTransferNotice;
use Minhaz\SlBankPricing\Frontend\ProductPriceDisplay;
use Minhaz\SlBankPricing\Frontend\SlipUpload;
use WC_Order;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Wires every plugin feature to its WordPress/WooCommerce hook. Kept as a
 * thin orchestrator — the actual behavior lives in the single-responsibility
 * classes it instantiates below.
 */
class Plugin
{
    private static ?Plugin $instance = null;
    private string $pluginFile;

    public static function instance(string $pluginFile): self
    {
        if (null === self::$instance) {
            self::$instance = new self($pluginFile);
        }

        return self::$instance;
    }

    private function __construct(string $pluginFile)
    {
        $this->pluginFile = $pluginFile;
    }

    public function run(): void
    {
        add_action('init', [$this, 'loadTextDomain']);
        add_action('plugins_loaded', [$this, 'runMigrations'], 5);

        Hpos::declareCompatibility($this->pluginFile);

        $settingsPage = new SettingsPage();
        add_action('admin_menu', [$settingsPage, 'addMenu']);

        $registrar = new SettingsRegistrar();
        add_action('admin_init', [$registrar, 'register']);

        $adminAssets = new AdminAssets($this->pluginFile);
        add_action('admin_enqueue_scripts', [$adminAssets, 'enqueue']);

        $exportImport = new ExportImport();
        add_action('admin_post_' . ExportImport::EXPORT_ACTION, [$exportImport, 'handleExport']);
        add_action('admin_post_' . ExportImport::IMPORT_ACTION, [$exportImport, 'handleImport']);

        $frontendAssets = new FrontendAssets($this->pluginFile);
        add_action('wp_enqueue_scripts', [$frontendAssets, 'enqueue']);

        $priceDisplay = new ProductPriceDisplay($this->pluginFile);
        add_action('woocommerce_single_product_summary', [$priceDisplay, 'render'], 25);

        $bankTransferNotice = new BankTransferNotice();
        add_action('woocommerce_before_cart_totals', [$bankTransferNotice, 'render']);
        add_action('woocommerce_before_checkout_form', [$bankTransferNotice, 'render']);

        $slipUpload = new SlipUpload();
        add_action('woocommerce_thankyou', [$slipUpload, 'renderUploadForm']);
        add_action('wp_ajax_slbp_upload_slip', [$slipUpload, 'handleAjaxUpload']);
        add_action('wp_ajax_nopriv_slbp_upload_slip', [$slipUpload, 'handleAjaxUpload']);
        add_action(
            'woocommerce_admin_order_data_after_billing_address',
            static function (WC_Order $order) use ($slipUpload): void {
                $slipUpload->renderInAdminOrder($order);
            }
        );
    }

    public function loadTextDomain(): void
    {
        load_plugin_textdomain(
            'sl-bank-pricing-for-woocommerce',
            false,
            dirname(plugin_basename($this->pluginFile)) . '/languages'
        );
    }

    public function runMigrations(): void
    {
        Migrator::maybeRun(SLBP_VERSION);
    }
}
