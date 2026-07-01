<?php

/**
 * Admin asset loading.
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing\Admin;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Enqueues the settings page's CSS/JS. Bootstrap is no longer loaded here —
 * the page now uses native wp-admin markup (form-table, nav-tab-wrapper)
 * plus a small BEM-named stylesheet of its own.
 */
class Assets
{
    private string $pluginFile;

    public function __construct(string $pluginFile)
    {
        $this->pluginFile = $pluginFile;
    }

    public function enqueue(string $hook): void
    {
        if ('woocommerce_page_sl-bank-pricing' !== $hook) {
            return;
        }

        $cssPath = plugin_dir_path($this->pluginFile) . 'assets/dist/admin.css';
        $jsPath = plugin_dir_path($this->pluginFile) . 'assets/dist/admin.js';

        wp_enqueue_media();

        wp_enqueue_style(
            'slbp-admin',
            plugin_dir_url($this->pluginFile) . 'assets/dist/admin.css',
            [],
            file_exists($cssPath) ? (string) filemtime($cssPath) : SLBP_VERSION
        );

        wp_enqueue_script(
            'slbp-admin',
            plugin_dir_url($this->pluginFile) . 'assets/dist/admin.js',
            [],
            file_exists($jsPath) ? (string) filemtime($jsPath) : SLBP_VERSION,
            true
        );
    }
}
