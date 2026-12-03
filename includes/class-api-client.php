<?php

if (!defined('ABSPATH')) {
    exit;
}

final class AiRep24Woo_API_Client
{
    private $settings;

    public function __construct()
    {
        $this->settings = AiRep24Woo_Settings::get();
    }

    public function onboarding_url()
    {
        $return_url = admin_url('admin.php?page=airep24woo');
        $params = [
            'platform' => 'woocommerce',
            'returnUrl' => $return_url,
            'storeUrl' => home_url('/'),
            'storeName' => get_bloginfo('name'),
        ];

        return trailingslashit($this->settings['widget_base_url']) . 'auth/register?' . http_build_query($params, '', '&');
    }

    public function checkout_url($plan = '')
    {
        $params = [
            'platform' => 'woocommerce',
            'siteId' => $this->settings['site_id'],
            'plan' => sanitize_key($plan),
            'returnUrl' => admin_url('admin.php?page=airep24woo&tab=billing'),
        ];

        return trailingslashit($this->settings['widget_base_url']) . 'billing/checkout?' . http_build_query($params, '', '&');
    }

    public function connect_store(array $payload)
    {
        return $this->request('POST', '/woocommerce/connect', $payload, 60);
    }

    public function get_remote_config()
    {
        if (empty($this->settings['connection_token'])) {
            return new WP_Error('airep24_not_connected', __('AiRep24 is not connected.', 'airep24woo'));
        }

        return $this->request('GET', '/woocommerce/config');
    }

    public function save_remote_config(array $config)
    {
        return $this->request('POST', '/woocommerce/config', $config);
    }

    public function sync_store(array $payload)
    {
        return $this->request('POST', '/woocommerce/sync', $payload, 60);
    }

    public function send_event($type, array $payload)
    {
        return $this->request('POST', '/woocommerce/events', [
            'type' => sanitize_key($type),
            'payload' => $payload,
        ], 15);
    }

    public function get_billing()
    {
        return $this->request('GET', '/woocommerce/billing');
    }

    public function list_conversations($status = 'ACTIVE')
    {
        return $this->request('GET', '/woocommerce/conversations?status=' . rawurlencode($status));
    }

    public function get_conversation_messages($external_id)
    {
        return $this->request('GET', '/woocommerce/conversations/' . rawurlencode($external_id) . '/messages');
    }

    public function send_human_reply($external_id, $text)
    {
        return $this->request('POST', '/woocommerce/conversations/' . rawurlencode($external_id) . '/messages', [
            'text' => $text,
        ]);
    }

    public function set_conversation_status($external_id, $status)
    {
        return $this->request('POST', '/woocommerce/conversations/' . rawurlencode($external_id) . '/status', [
            'status' => $status,
        ]);
    }

    public function list_memory()
    {
        return $this->request('GET', '/woocommerce/memory');
    }

    public function forget_visitor($visitor_id)
    {
        return $this->request('DELETE', '/woocommerce/memory/' . rawurlencode($visitor_id));
    }

    public function list_knowledge_gaps()
    {
        return $this->request('GET', '/woocommerce/knowledge-gaps');
    }

    public function get_revenue($days = 30)
    {
        $safe_days = in_array((int) $days, [7, 30, 90], true) ? (int) $days : 30;
        return $this->request('GET', '/woocommerce/revenue?days=' . $safe_days);
    }

    public function sync_revenue_snapshot(array $payload)
    {
        return $this->request('POST', '/woocommerce/revenue/snapshot', $payload, 15);
    }

    private function request($method, $path, array $body = null, $timeout = 20)
    {
        $url = rtrim($this->settings['api_base_url'], '/') . $path;
        $args = [
            'method' => $method,
            'timeout' => $timeout,
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'X-AiRep24-Platform' => 'woocommerce',
                'X-AiRep24-Site' => $this->settings['site_id'],
                'Authorization' => 'Bearer ' . $this->settings['connection_token'],
            ],
        ];

        if ($body !== null) {
            $args['body'] = wp_json_encode($body);
        }

        $response = wp_remote_request($url, $args);
        if (is_wp_error($response)) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code($response);
        $raw = wp_remote_retrieve_body($response);
        $decoded = json_decode($raw, true);
        if ($code < 200 || $code >= 300) {
            return new WP_Error('airep24_api_error', sprintf('AiRep24 API returned HTTP %d.', $code), [
                'status' => $code,
                'body' => $decoded ?: $raw,
            ]);
        }

        return is_array($decoded) ? $decoded : [];
    }
}
