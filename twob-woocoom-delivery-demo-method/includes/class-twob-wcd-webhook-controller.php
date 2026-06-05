<?php

defined('ABSPATH') || exit;

final class TWOB_WCD_Webhook_Controller
{
    private TWOB_WCD_Logger $logger;

    private array $allowedStatuses = [
        'created',
        'in_transit',
        'delivered',
        'failed',
        'cancelled',
    ];

    public function __construct(TWOB_WCD_Logger $logger)
    {
        $this->logger = $logger;
    }

    public function register(): void
    {
        add_action('rest_api_init', [$this, 'registerRoutes']);
    }

    public function registerRoutes(): void
    {
        register_rest_route('twob/v1', '/delivery/update', [
            'methods' => WP_REST_Server::CREATABLE,
            'callback' => [$this, 'handleDeliveryUpdate'],
            'permission_callback' => [$this, 'authorizeRequest'],
        ]);
    }

    public function authorizeRequest(WP_REST_Request $request): bool
    {
        $settings = get_option(TWOB_WCD_OPTION, []);

        if (($settings['enabled'] ?? 'yes') !== 'yes') {
            return false;
        }

        $apiToken = (string) ($settings['api_token'] ?? '');

        if ($apiToken === '') {
            return false;
        }

        $providedToken = (string) $request->get_header('x-twob-token');

        if ($providedToken === '') {
            return false;
        }

        return hash_equals($apiToken, $providedToken);
    }

    public function handleDeliveryUpdate(WP_REST_Request $request): WP_REST_Response
    {
        $payload = $request->get_json_params();

        if (!is_array($payload)) {
            return $this->errorResponse(
                'twob_invalid_json',
                'Invalid JSON payload.',
                400
            );
        }

        $eventId = isset($payload['event_id'])
            ? sanitize_text_field((string) $payload['event_id'])
            : '';

        $orderId = isset($payload['order_id'])
            ? absint($payload['order_id'])
            : 0;

        $deliveryStatus = isset($payload['delivery_status'])
            ? sanitize_key((string) $payload['delivery_status'])
            : '';

        $trackingNumber = isset($payload['tracking_number'])
            ? sanitize_text_field((string) $payload['tracking_number'])
            : '';

        $estimatedDelivery = isset($payload['estimated_delivery'])
            ? sanitize_text_field((string) $payload['estimated_delivery'])
            : '';

        if (!$orderId) {
            return $this->errorResponse(
                'twob_missing_order_id',
                'order_id is required.',
                422
            );
        }

        if ($deliveryStatus === '') {
            return $this->errorResponse(
                'twob_missing_delivery_status',
                'delivery_status is required.',
                422
            );
        }

        if (!in_array($deliveryStatus, $this->allowedStatuses, true)) {
            return $this->errorResponse(
                'twob_invalid_delivery_status',
                'Invalid delivery_status.',
                422
            );
        }

        $order = wc_get_order($orderId);

        if (!$order instanceof WC_Order) {
            return $this->errorResponse(
                'twob_order_not_found',
                'Order not found.',
                404
            );
        }

        if ($eventId !== '') {
            $lastEventId = (string) $order->get_meta('_twob_last_event_id');


            if ($lastEventId !== '' && hash_equals($lastEventId, $eventId)) {
                $this->logger->info('Duplicate TWOB delivery event skipped.', [
                    'order_id' => $orderId,
                    'event_id' => $eventId,
                ]);

                return new WP_REST_Response([
                    'success' => true,
                    'duplicate' => true,
                    'order_id' => $orderId,
                    'event_id' => $eventId,
                ], 200);
            }

            $order->update_meta_data('_twob_last_event_id', $eventId);
        }

        $order->update_meta_data('_twob_delivery_status', $deliveryStatus);

        if ($trackingNumber !== '') {
            $order->update_meta_data('_twob_tracking_number', $trackingNumber);
        }

        if ($estimatedDelivery !== '') {
            $order->update_meta_data('_twob_estimated_delivery', $estimatedDelivery);
        }

        $note = sprintf(
            'TWOB delivery update: status=%s, tracking=%s, estimated_delivery=%s',
            $deliveryStatus,
            $trackingNumber !== '' ? $trackingNumber : '-',
            $estimatedDelivery !== '' ? $estimatedDelivery : '-'
        );

        $order->add_order_note($note);

        if ($deliveryStatus === 'delivered' && $order->get_status() !== 'completed') {
            $order->update_status(
                'completed',
                'TWOB delivery marked as delivered.'
            );
        }

        if ($deliveryStatus === 'cancelled') {
            $order->add_order_note(
                'TWOB delivery was cancelled by external delivery API.'
            );
        }

        if ($deliveryStatus === 'failed') {
            $order->add_order_note(
                'TWOB delivery failed according to external delivery API.'
            );
        }

        $order->save();

        $this->logger->info('TWOB delivery update handled.', [ 
            'event_id' => $eventId,
            'order_id' => $orderId,
            'delivery_status' => $deliveryStatus,
            'tracking_number' => $trackingNumber,
            'estimated_delivery' => $estimatedDelivery,
        ]);

        return new WP_REST_Response([
            'success' => true,
            'event_id' => $eventId,
            'order_id' => $orderId,
            'delivery_status' => $deliveryStatus,
            'tracking_number' => $trackingNumber,
            'estimated_delivery' => $estimatedDelivery,
        ], 200);
    }

    private function errorResponse(
        string $code,
        string $message,
        int $status
    ): WP_REST_Response {
        $this->logger->error($message, [
            'code' => $code,
            'status' => $status,
        ]);

        return new WP_REST_Response([
            'success' => false,
            'code' => $code,
            'message' => $message,
        ], $status);
    }
}
