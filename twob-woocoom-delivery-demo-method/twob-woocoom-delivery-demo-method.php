<?php
/**
 * Plugin Name: TWOB WooCommerce Delivery Demo Method
 * Author: TWOB
 * Requires PHP: 8.0
 * Requires Plugins: woocommerce
 */

defined('ABSPATH') || exit;

const TWOB_WCD_VERSION = '3.0.0';
const TWOB_WCD_FILE = __FILE__;
const TWOB_WCD_PATH = __DIR__ . '/';
const TWOB_WCD_OPTION = 'twob_wcd_settings';

require_once TWOB_WCD_PATH . 'includes/class-twob-wcd-plugin.php';

register_activation_hook(__FILE__, ['TWOB_WCD_Plugin', 'activate']);

add_action('plugins_loaded', static function (): void {
    TWOB_WCD_Plugin::instance()->boot();
});
