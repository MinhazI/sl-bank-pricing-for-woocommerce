<?php

/**
 * Payment slip upload for bank transfer orders.
 *
 * @package SlBankPricing
 */

namespace Minhaz\SlBankPricing\Frontend;

use WC_Order;

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Lets a customer upload proof of a direct bank transfer on the
 * order-received (thank-you) page. Implemented there rather than as a
 * checkout form field because the thank-you page is a plain PHP template
 * regardless of whether the store uses classic or block-based checkout, so
 * it works either way without needing the Checkout Blocks field API.
 *
 * The uploaded file is stored via the order CRUD API
 * ($order->update_meta_data()/save()), which keeps this HPOS-safe.
 */
class SlipUpload
{
    private const META_KEY = '_slbp_payment_slip_url';
    private const ALLOWED_MIME_TYPES = [
        'jpg|jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'pdf' => 'application/pdf',
    ];
    private const MAX_FILE_SIZE = 5 * 1024 * 1024;

    public function renderUploadForm(int $orderId): void
    {
        $order = wc_get_order($orderId);

        if (! $order instanceof WC_Order || 'bacs' !== $order->get_payment_method()) {
            return;
        }

        $existingSlip = $order->get_meta(self::META_KEY);

        echo '<section class="slbp-slip-upload">';
        echo '<h2 class="slbp-slip-upload__title">' .
            esc_html__('Upload Your Payment Slip', 'sl-bank-pricing-for-woocommerce') . '</h2>';

        if ($existingSlip) {
            echo '<p class="slbp-slip-upload__done">' .
                esc_html__('Thanks, we\'ve received your payment slip.', 'sl-bank-pricing-for-woocommerce') .
                '</p>';
            echo '</section>';
            return;
        }

        echo '<p class="slbp-slip-upload__intro">' . esc_html__(
            'Already transferred the amount? Upload your bank slip or screenshot here so we can confirm it faster.',
            'sl-bank-pricing-for-woocommerce'
        ) . '</p>';
        ?>
        <form class="slbp-slip-upload__form" method="post" enctype="multipart/form-data">
            <input type="file" name="slbp_slip" accept=".jpg,.jpeg,.png,.pdf" required />
            <input type="hidden" name="order_id" value="<?php echo esc_attr((string) $order->get_id()); ?>" />
            <input type="hidden" name="order_key" value="<?php echo esc_attr($order->get_order_key()); ?>" />
            <?php wp_nonce_field('slbp_slip_upload', 'nonce'); ?>
            <button type="submit" class="slbp-slip-upload__submit button">
                <?php esc_html_e('Upload Slip', 'sl-bank-pricing-for-woocommerce'); ?>
            </button>
            <p class="slbp-slip-upload__status" role="status"></p>
        </form>
        <?php
        echo '</section>';
    }

    public function handleAjaxUpload(): void
    {
        check_ajax_referer('slbp_slip_upload', 'nonce');

        $orderId = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;
        $orderKey = isset($_POST['order_key']) ? sanitize_text_field(wp_unslash($_POST['order_key'])) : '';
        $order = $orderId ? wc_get_order($orderId) : false;

        if (! $order instanceof WC_Order || ! hash_equals($order->get_order_key(), $orderKey)) {
            wp_send_json_error(['message' => __('Order not found.', 'sl-bank-pricing-for-woocommerce')], 404);
        }

        if (empty($_FILES['slbp_slip']) || ! is_array($_FILES['slbp_slip'])) {
            wp_send_json_error(['message' => __('No file received.', 'sl-bank-pricing-for-woocommerce')], 400);
        }

        $file = $_FILES['slbp_slip'];

        if (UPLOAD_ERR_OK !== ($file['error'] ?? UPLOAD_ERR_NO_FILE)) {
            wp_send_json_error(
                ['message' => __('Upload failed, please try again.', 'sl-bank-pricing-for-woocommerce')],
                400
            );
        }

        if (($file['size'] ?? 0) > self::MAX_FILE_SIZE) {
            wp_send_json_error(
                ['message' => __('File is too large (max 5MB).', 'sl-bank-pricing-for-woocommerce')],
                400
            );
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';

        $upload = wp_handle_upload($file, [
            'test_form' => false,
            'mimes' => self::ALLOWED_MIME_TYPES,
        ]);

        if (isset($upload['error'])) {
            wp_send_json_error(['message' => $upload['error']], 400);
        }

        $order->update_meta_data(self::META_KEY, esc_url_raw($upload['url']));
        $order->add_order_note(
            __(
                'Customer uploaded a payment slip for this direct bank transfer order.',
                'sl-bank-pricing-for-woocommerce'
            )
        );
        $order->save();

        $this->notifyAdmin($order, $upload['url']);

        wp_send_json_success([
            'message' => __('Thanks, we\'ve received your payment slip.', 'sl-bank-pricing-for-woocommerce'),
        ]);
    }

    private function notifyAdmin(WC_Order $order, string $slipUrl): void
    {
        $subject = sprintf(
            /* translators: %s: order number */
            __('Payment slip uploaded for order #%s', 'sl-bank-pricing-for-woocommerce'),
            $order->get_order_number()
        );

        $message = sprintf(
            /* translators: 1: order number, 2: slip URL */
            __("A payment slip was uploaded for order #%1\$s.\n\nSlip: %2\$s", 'sl-bank-pricing-for-woocommerce'),
            $order->get_order_number(),
            $slipUrl
        );

        wp_mail(get_option('admin_email'), $subject, $message);
    }

    public function renderInAdminOrder(WC_Order $order): void
    {
        $slipUrl = $order->get_meta(self::META_KEY);

        if (! $slipUrl) {
            return;
        }
        ?>
        <p class="form-field slbp-admin-slip">
            <strong><?php esc_html_e('Payment Slip', 'sl-bank-pricing-for-woocommerce'); ?>:</strong>
            <a href="<?php echo esc_url($slipUrl); ?>" target="_blank" rel="noopener noreferrer">
                <?php esc_html_e('View uploaded slip', 'sl-bank-pricing-for-woocommerce'); ?>
            </a>
        </p>
        <?php
    }
}
