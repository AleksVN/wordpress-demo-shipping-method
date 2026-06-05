<?php

defined('ABSPATH') || exit;

final class TWOB_WCD_Settings_Page
{
    public function register(): void
    {
        add_action('admin_menu', [$this, 'addMenuPage']);
        add_action('admin_init', [$this, 'registerSettings']);
        add_action('admin_post_twob_wcd_regenerate_token', [$this, 'regenerateApiToken']);
    }

    public function addMenuPage(): void
    {
        add_submenu_page(
            'woocommerce',
            __('TWOB Delivery', 'twob-woocoom-delivery-demo-method'),
            __('TWOB Delivery', 'twob-woocoom-delivery-demo-method'),
            'manage_woocommerce',
            'twob-wcd-settings',
            [$this, 'renderPage']
        );
    }

    public function registerSettings(): void
    {
        register_setting('twob_wcd_settings_group', TWOB_WCD_OPTION, [
            'type' => 'array',
            'sanitize_callback' => [$this, 'sanitizeSettings'],
            'default' => [],
        ]);
    }

    public function sanitizeSettings(array $input): array
    {
        $current = get_option(TWOB_WCD_OPTION, []);

        return [
            'enabled' => isset($input['enabled']) && $input['enabled'] === 'yes' ? 'yes' : 'no',
            'api_token' => sanitize_text_field($current['api_token'] ?? TWOB_WCD_Plugin::generateApiToken()),
            'debug_log' => isset($input['debug_log']) && $input['debug_log'] === 'yes' ? 'yes' : 'no',
        ];
    }

    public function regenerateApiToken(): void
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('You do not have permission to regenerate this token.', 'twob-woocoom-delivery-demo-method'));
        }

        check_admin_referer('twob_wcd_regenerate_token');

        $settings = get_option(TWOB_WCD_OPTION, []);

        if (!is_array($settings)) {
            $settings = [];
        }

        $settings['api_token'] = TWOB_WCD_Plugin::generateApiToken();

        update_option(TWOB_WCD_OPTION, $settings, false);

        wp_safe_redirect(
            add_query_arg(
                [
                    'page' => 'twob-wcd-settings',
                    'twob_token_regenerated' => '1',
                ],
                admin_url('admin.php')
            )
        );
        exit;
    }

    public function renderPage(): void
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(esc_html__('You do not have permission to access this page.', 'twob-woocoom-delivery-demo-method'));
        }

        $settings = get_option(TWOB_WCD_OPTION, []);

        if (!is_array($settings)) {
            $settings = [];
        }

        $webhookUrl = rest_url('twob/v1/delivery/update');
        $apiToken = (string) ($settings['api_token'] ?? '');
        ?>
        <div class="wrap">
            <h1><?php echo esc_html__('TWOB Delivery Integration', 'twob-woocoom-delivery-demo-method'); ?></h1>

            <?php if (isset($_GET['twob_token_regenerated'])) : ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php echo esc_html__('API token regenerated.', 'twob-woocoom-delivery-demo-method'); ?></p>
                </div>
            <?php endif; ?>

            <form method="post" action="options.php">
                <?php settings_fields('twob_wcd_settings_group'); ?>

                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><?php echo esc_html__('Integration enabled', 'twob-woocoom-delivery-demo-method'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="<?php echo esc_attr(TWOB_WCD_OPTION); ?>[enabled]" value="yes" <?php checked(($settings['enabled'] ?? 'yes'), 'yes'); ?>>
                                <?php echo esc_html__('Enable TWOB delivery integration', 'twob-woocoom-delivery-demo-method'); ?>
                            </label>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="twob_webhook_url"><?php echo esc_html__('Delivery API URL', 'twob-woocoom-delivery-demo-method'); ?></label>
                        </th>
                        <td>
                            <input id="twob_webhook_url" class="large-text code" type="text" readonly value="<?php echo esc_attr($webhookUrl); ?>">
                            <p class="description"><?php echo esc_html__('External delivery service sends POST requests to this URL.', 'twob-woocoom-delivery-demo-method'); ?></p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row">
                            <label for="twob_api_token"><?php echo esc_html__('API Token', 'twob-woocoom-delivery-demo-method'); ?></label>
                        </th>
                        <td>
                            <input id="twob_api_token" class="large-text code" type="text" readonly value="<?php echo esc_attr($apiToken); ?>">
                            <p class="description"><?php echo esc_html__('Send this token in the X-TWOB-TOKEN request header.', 'twob-woocoom-delivery-demo-method'); ?></p>
                        </td>
                    </tr>

                    <tr>
                        <th scope="row"><?php echo esc_html__('Debug log', 'twob-woocoom-delivery-demo-method'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox" name="<?php echo esc_attr(TWOB_WCD_OPTION); ?>[debug_log]" value="yes" <?php checked(($settings['debug_log'] ?? 'yes'), 'yes'); ?>>
                                <?php echo esc_html__('Write logs to WooCommerce logs', 'twob-woocoom-delivery-demo-method'); ?>
                            </label>
                        </td>
                    </tr>
                </table>

                <?php submit_button(__('Save settings', 'twob-woocoom-delivery-demo-method')); ?>
            </form>

            <hr>

            <h2><?php echo esc_html__('Regenerate API Token', 'twob-woocoom-delivery-demo-method'); ?></h2>
            <p><?php echo esc_html__('Use this only if the current token was exposed. After regeneration, update the external delivery service settings.', 'twob-woocoom-delivery-demo-method'); ?></p>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="twob_wcd_regenerate_token">
                <?php wp_nonce_field('twob_wcd_regenerate_token'); ?>
                <?php submit_button(__('Regenerate token', 'twob-woocoom-delivery-demo-method'), 'secondary'); ?>
            </form>
        </div>
        <?php
    }
}
