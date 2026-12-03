<?php

if (!defined('ABSPATH')) {
    exit;
}

final class AiRep24Woo_Widget
{
    public static function init()
    {
        add_action('wp_footer', [__CLASS__, 'render_embed'], 100);
        add_action('wp_ajax_airep24woo_tag_session', [__CLASS__, 'handle_tag_session']);
        add_action('wp_ajax_nopriv_airep24woo_tag_session', [__CLASS__, 'handle_tag_session']);
        add_action('woocommerce_checkout_create_order', [__CLASS__, 'attach_session_to_order'], 20, 2);
    }

    public static function handle_tag_session()
    {
        $session_id = sanitize_text_field($_POST['session_id'] ?? '');
        if ($session_id && function_exists('WC') && WC()->session) {
            WC()->session->set('_airep24_session', substr($session_id, 0, 120));
        }
        wp_send_json_success(['tagged' => (bool) $session_id]);
    }

    public static function attach_session_to_order($order, $data)
    {
        if (!function_exists('WC') || !WC()->session || !$order) {
            return;
        }
        $session_id = WC()->session->get('_airep24_session');
        if (!empty($session_id)) {
            // Merge-safe hidden order meta: never overwrites other order meta or notes.
            $order->update_meta_data('_airep24_session', sanitize_text_field($session_id));
        }
    }

    public static function render_embed()
    {
        if (is_admin()) {
            return;
        }

        $settings = AiRep24Woo_Settings::get();
        if (empty($settings['widget_enabled']) || empty($settings['bot_key'])) {
            return;
        }

        $src = trailingslashit($settings['widget_base_url']) . 'v1/widgets/' . rawurlencode($settings['bot_key']) . '/embed.js';
        $ajax_url = admin_url('admin-ajax.php');
        $storage_prefix = 'airep24_' . $settings['bot_key'] . '_';
        printf("\n<!-- AiRep24 Assistant -->\n<script async src=\"%s\"></script>\n", esc_url($src));
        printf(
            "<script>(function(){var u=%s,p=%s,sent='';function tag(sid){if(!sid||sid===sent)return;sent=sid;var f=new FormData();f.append('action','airep24woo_tag_session');f.append('session_id',sid);fetch(u,{method:'POST',body:f,credentials:'same-origin',keepalive:true}).catch(function(){});}function activeSid(){try{var st=JSON.parse(sessionStorage.getItem(p+'chat_state')||'{}');if(st&&Array.isArray(st.messages)&&st.messages.length>0){return localStorage.getItem(p+'session')||'';}}catch(_e){}return '';}window.addEventListener('airep24:cart_add',function(e){tag((e&&e.detail&&e.detail.sessionId)||activeSid());});if(window.jQuery){window.jQuery(document.body).on('added_to_cart',function(){tag(activeSid());});}document.addEventListener('submit',function(e){var form=e&&e.target;if(form&&form.matches&&(form.matches('form.cart')||form.matches('form.checkout'))){tag(activeSid());}},true);})();</script>\n",
            wp_json_encode($ajax_url),
            wp_json_encode($storage_prefix)
        );
    }
}
