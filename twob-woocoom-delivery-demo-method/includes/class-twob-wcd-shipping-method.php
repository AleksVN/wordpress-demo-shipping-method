<?php

defined('ABSPATH') || exit;

if (!class_exists('WC_Shipping_Method')) {
    return;
}

final class TWOB_WCD_Shipping_Method extends WC_Shipping_Method
{
    public function __construct($instance_id = 0)
    {
        $this->id = 'twob_demo_shipping';
        $this->instance_id = absint($instance_id);
        $this->method_title = __('TWOB Delivery Demo Method', 'twob-woocoom-delivery-demo-method');
        $this->method_description = __('Demo custom delivery method from TWOB plugin.', 'twob-woocoom-delivery-demo-method');
        $this->supports = [
            'shipping-zones',
            'instance-settings',
            'instance-settings-modal',
        ];

        $this->init();
    }

    public function init(): void
    {
        $this->init_form_fields();
        $this->init_settings();

        $this->title = $this->get_option('title', __('TWOB Courier', 'twob-woocoom-delivery-demo-method'));
        $this->enabled = $this->get_option('enabled', 'yes');

        add_action('woocommerce_update_options_shipping_' . $this->id, [$this, 'process_admin_options']);
    }

    public function init_form_fields(): void
    {
        $this->instance_form_fields = [
            'enabled' => [
                'title' => __('Enable/Disable', 'twob-woocoom-delivery-demo-method'),
                'type' => 'checkbox',
                'label' => __('Enable TWOB shipping', 'twob-woocoom-delivery-demo-method'),
                'default' => 'yes',
            ],
            'title' => [
                'title' => __('Title', 'twob-woocoom-delivery-demo-method'),
                'type' => 'text',
                'default' => __('TWOB Courier', 'twob-woocoom-delivery-demo-method'),
                'desc_tip' => true,
            ],
            'cost' => [
                'title' => __('Cost', 'twob-woocoom-delivery-demo-method'),
                'type' => 'price',
                'default' => '80',
                'desc_tip' => true,
            ],
        ];
    }

    public function calculate_shipping($package = []): void
    {
        $cost = (float) $this->get_option('cost', 80);

        $this->add_rate([
            'id' => $this->get_rate_id(),
            'label' => $this->title,
            'cost' => max(0, $cost),
        ]);
    }
}
