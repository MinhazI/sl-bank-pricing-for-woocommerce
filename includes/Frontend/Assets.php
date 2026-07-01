<?php

/**
 * Frontend asset loading.
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing\Frontend;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Enqueues the storefront-facing CSS/JS.
 */
class Assets
{
    private string $pluginFile;

    public function __construct(string $pluginFile)
    {
        $this->pluginFile = $pluginFile;
    }

    public function enqueue(): void
    {
        $cssPath = plugin_dir_path($this->pluginFile) . 'assets/dist/frontend.css';
        $jsPath = plugin_dir_path($this->pluginFile) . 'assets/dist/frontend.js';

        wp_enqueue_style(
            'slbp-frontend',
            plugin_dir_url($this->pluginFile) . 'assets/dist/frontend.css',
            [],
            file_exists($cssPath) ? (string) filemtime($cssPath) : SLBP_VERSION
        );

        if (file_exists($jsPath)) {
            wp_enqueue_script(
                'slbp-frontend',
                plugin_dir_url($this->pluginFile) . 'assets/dist/frontend.js',
                [],
                (string) filemtime($jsPath),
                true
            );

            wp_localize_script('slbp-frontend', 'slbpFrontend', [
                'ajaxUrl' => admin_url('admin-ajax.php'),
            ]);
        }
    }
}
