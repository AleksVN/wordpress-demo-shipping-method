<?php

defined('ABSPATH') || exit;

final class TWOB_WCD_Plugin
{
    private static ?self $instance = null;

    private ?TWOB_WCD_Logger $logger = null;

    public static function instance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    private function __construct()
    {
    }

    public function boot(): void
    {
        if (!class_exists('WooCommerce')) {
            add_action('admin_notices', [$this, 'renderMissingWooCommerceNotice']);
            return;
        }

        $this->loadClasses();

        $this->logger = new TWOB_WCD_Logger();

        $settingsPage = new TWOB_WCD_Settings_Page();
        $settingsPage->register();

        $checkout = new TWOB_WCD_Checkout($this->logger);
        $checkout->register();

        $webhookController = new TWOB_WCD_Webhook_Controller($this->logger);
        $webhookController->register();

        add_action('woocommerce_shipping_init', [$this, 'loadShippingMethod']);
        add_filter('woocommerce_shipping_methods', [$this, 'registerShippingMethod']);
    }

    private function loadClasses(): void
    {
        require_once TWOB_WCD_PATH . 'includes/class-twob-wcd-logger.php';
        require_once TWOB_WCD_PATH . 'includes/class-twob-wcd-settings-page.php';
        require_once TWOB_WCD_PATH . 'includes/class-twob-wcd-checkout.php';
        require_once TWOB_WCD_PATH . 'includes/class-twob-wcd-webhook-controller.php';
    }

    public function loadShippingMethod(): void
    {
        require_once TWOB_WCD_PATH . 'includes/class-twob-wcd-shipping-method.php';
    }

    public function registerShippingMethod(array $methods): array
    {
        $methods['twob_demo_shipping'] = 'TWOB_WCD_Shipping_Method';

        return $methods;
    }

    public function renderMissingWooCommerceNotice(): void
    {
        echo '<div class="notice notice-error"><p>'
            . esc_html__(
                'TWOB WooCommerce Delivery Demo Method requires WooCommerce to be installed and active.',
                'twob-woocoom-delivery-demo-method'
            )
            . '</p></div>';
    }

    public static function activate(): void
    {
        $settings = get_option(TWOB_WCD_OPTION);

        if (!is_array($settings)) {
            add_option(
                TWOB_WCD_OPTION,
                [
                    'enabled' => 'yes',
                    'api_token' => self::generateApiToken(),
                    'debug_log' => 'yes',
                ],
                '',
                false
            );

            return;
        }

        if (empty($settings['api_token'])) {
            $settings['api_token'] = self::generateApiToken();
            update_option(TWOB_WCD_OPTION, $settings, false);
        }
    }

    public static function generateApiToken(): string
    {
        return wp_generate_password(48, false, false);
    }
}
