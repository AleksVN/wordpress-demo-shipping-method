<?php

defined('ABSPATH') || exit;

final class TWOB_WCD_Checkout
{
    private TWOB_WCD_Logger $logger;

    public function __construct(TWOB_WCD_Logger $logger)
    {
        $this->logger = $logger;
    }

    public function register(): void
    {
        /*
         * Classic WooCommerce checkout.
         */
        add_action(
            'woocommerce_review_order_before_submit',
            [$this, 'renderClassicCheckoutNonce']
        );

        add_action(
            'woocommerce_checkout_process',
            [$this, 'validateClassicCheckoutNonce']
        );

        add_action(
            'woocommerce_checkout_create_order',
            [$this, 'saveClassicCheckoutMeta'],
            10,
            2
        );

        /*
         * WooCommerce Blocks checkout.
         */
        add_action(
            'woocommerce_store_api_checkout_update_order_from_request',
            [$this, 'validateBlocksCheckoutRequest'],
            10,
            2
        );
    }

    public function renderClassicCheckoutNonce(): void
    {
        wp_nonce_field(
            'twob_wcd_checkout',
            'twob_wcd_nonce'
        );
    }

    public function validateClassicCheckoutNonce(): void
    {
        if ($this->isBlocksCheckoutRequest()) {
            return;
        }

        $nonce = isset($_POST['twob_wcd_nonce'])
            ? sanitize_text_field(wp_unslash($_POST['twob_wcd_nonce']))
            : '';

        if (!wp_verify_nonce($nonce, 'twob_wcd_checkout')) {
            wc_add_notice(
                esc_html__(
                    'Security check failed. Please refresh checkout and try again.',
                    'twob-woocoom-delivery-demo-method'
                ),
                'error'
            );

            $this->logger->error('Classic checkout nonce validation failed.');
        }
    }

    public function saveClassicCheckoutMeta(WC_Order $order, array $data): void
    {
        if ($this->isBlocksCheckoutRequest()) {
            return;
        }

        $nonce = isset($_POST['twob_wcd_nonce'])
            ? sanitize_text_field(wp_unslash($_POST['twob_wcd_nonce']))
            : '';

        if (wp_verify_nonce($nonce, 'twob_wcd_checkout')) {
            $order->update_meta_data(
                '_twob_checkout_security',
                'classic_nonce_verified'
            );

            $this->logger->info('Classic checkout nonce verified.');
        }
    }

    public function validateBlocksCheckoutRequest(
        WC_Order $order,
        WP_REST_Request $request
    ): void {
        $storeApiNonce = $request->get_header('Nonce');

        if (empty($storeApiNonce)) {
            $storeApiNonce = $request->get_header('X-WC-Store-API-Nonce');
        }

        if (empty($storeApiNonce)) {
            $this->logger->error('Blocks checkout Store API nonce is missing.');

            throw new Exception(
                esc_html__(
                    'Store API security nonce is missing.',
                    'twob-woocoom-delivery-demo-method'
                )
            );
        }

        $order->update_meta_data(
            '_twob_checkout_security',
            'store_api_nonce_present'
        );

        $this->logger->info('Blocks checkout Store API nonce detected.');
    }

    private function isBlocksCheckoutRequest(): bool
    {
        if (!defined('REST_REQUEST') || !REST_REQUEST) {
            return false;
        }

        $uri = isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])): '';

        return str_contains($uri, '/wc/store/');
    }
}