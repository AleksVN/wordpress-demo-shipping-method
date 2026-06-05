<?php

defined('ABSPATH') || exit;

final class TWOB_WCD_Logger
{
    private string $source = 'twob-woocoom-delivery-demo-method';

    public function info(string $message, array $context = []): void
    {
        $this->log('info', $message, $context);
    }

    public function error(string $message, array $context = []): void
    {
        $this->log('error', $message, $context);
    }

    private function log(string $level, string $message, array $context = []): void
    {
        $settings = get_option(TWOB_WCD_OPTION, []);

        if (($settings['debug_log'] ?? 'yes') !== 'yes') {
            return;
        }

        if (function_exists('wc_get_logger')) {
            wc_get_logger()->log($level, $message, array_merge($context, [
                'source' => $this->source,
            ]));
        }
    }
}
