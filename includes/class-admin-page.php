<?php

if (!defined('ABSPATH')) {
    exit;
}

final class AiRep24Woo_Admin_Page
{
    public static function init()
    {
        add_action('admin_menu', [__CLASS__, 'register_menu']);
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_assets']);
        add_action('admin_post_airep24woo_connect', [__CLASS__, 'handle_connect']);
        add_action('admin_post_airep24woo_save', [__CLASS__, 'handle_save']);
        add_action('admin_post_airep24woo_sync', [__CLASS__, 'handle_sync']);
        add_action('admin_post_airep24woo_reply', [__CLASS__, 'handle_reply']);
        add_action('admin_post_airep24woo_resolve', [__CLASS__, 'handle_resolve']);
        add_action('admin_post_airep24woo_forget', [__CLASS__, 'handle_forget']);
    }

    public static function register_menu()
    {
        add_menu_page(
            __('AiRep24', 'airep24woo'),
            __('AiRep24', 'airep24woo'),
            'manage_woocommerce',
            'airep24woo',
            [__CLASS__, 'render'],
            'dashicons-format-chat',
            56
        );
    }

    public static function enqueue_assets($hook)
    {
        if ($hook !== 'toplevel_page_airep24woo') {
            return;
        }
        wp_enqueue_style('airep24woo-admin', AIREP24WOO_URL . 'assets/admin.css', [], AIREP24WOO_VERSION);
        wp_enqueue_script('airep24woo-admin', AIREP24WOO_URL . 'assets/admin.js', [], AIREP24WOO_VERSION, true);
    }

    public static function handle_connect()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('Permission denied.', 'airep24woo'));
        }
        check_admin_referer('airep24woo_connect');

        $settings = AiRep24Woo_Settings::get();
        $client = new AiRep24Woo_API_Client();
        $result = $client->connect_store(AiRep24Woo_Sync::build_store_payload());

        if (is_wp_error($result)) {
            $settings['last_sync_status'] = $result->get_error_message();
            AiRep24Woo_Settings::update($settings);
            wp_safe_redirect(admin_url('admin.php?page=airep24woo&tab=connection&connected=0'));
            exit;
        }

        $settings['connection_token'] = sanitize_text_field($result['connectionToken'] ?? $settings['connection_token']);
        $settings['tenant_id'] = sanitize_text_field($result['tenantId'] ?? $settings['tenant_id']);
        $settings['site_id'] = sanitize_text_field($result['siteId'] ?? $settings['site_id']);
        $settings['bot_key'] = sanitize_text_field($result['botKey'] ?? $settings['bot_key']);
        $settings['bot_name'] = sanitize_text_field($result['botName'] ?? $settings['bot_name']);
        if (!empty($result['billing']) && is_array($result['billing'])) {
            $settings['plan'] = sanitize_text_field($result['billing']['plan'] ?? $settings['plan']);
            $settings['plan_status'] = sanitize_text_field($result['billing']['status'] ?? $settings['plan_status']);
        }
        if (!empty($result['widget']) && is_array($result['widget'])) {
            $settings['widget_enabled'] = empty($result['widget']['enabled']) ? '0' : '1';
            $settings['voice_enabled'] = empty($result['widget']['voiceModeEnabled']) ? '0' : '1';
            $settings['primary_color'] = AiRep24Woo_Settings::sanitize_css_color_value($result['widget']['primaryGradient'] ?? $result['widget']['primaryColor'] ?? '', $settings['primary_color']);
            $settings['background_color'] = AiRep24Woo_Settings::sanitize_css_color_value($result['widget']['backgroundColor'] ?? '', $settings['background_color']);
            $settings['position'] = sanitize_key($result['widget']['position'] ?? $settings['position']);
            $settings['avatar_id'] = sanitize_key($result['widget']['characterId'] ?? $settings['avatar_id']);
        }
        if (!empty($result['persona']) && is_array($result['persona'])) {
            $settings['welcome_message'] = sanitize_textarea_field($result['persona']['welcomeMessage'] ?? $settings['welcome_message']);
            $settings['tone'] = sanitize_key($result['persona']['tone'] ?? $settings['tone']);
        }
        if (!empty($result['sitePalette']) && is_array($result['sitePalette'])) {
            $settings['site_palette'] = $result['sitePalette'];
        }
        $settings['last_sync_at'] = current_time('mysql');
        $stored = isset($result['sync']['stored']) ? (int) $result['sync']['stored'] : 0;
        $settings['last_sync_status'] = sprintf(__('Connected and synced %d knowledge items.', 'airep24woo'), $stored);

        AiRep24Woo_Settings::update($settings);
        wp_safe_redirect(admin_url('admin.php?page=airep24woo&connected=1'));
        exit;
    }

    public static function handle_save()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('Permission denied.', 'airep24woo'));
        }
        check_admin_referer('airep24woo_save');

        $settings = AiRep24Woo_Settings::get();
        $settings['api_base_url'] = esc_url_raw($_POST['api_base_url'] ?? $settings['api_base_url']);
        $settings['widget_base_url'] = esc_url_raw($_POST['widget_base_url'] ?? $settings['widget_base_url']);
        $settings['connection_token'] = sanitize_text_field($_POST['connection_token'] ?? $settings['connection_token']);
        $settings['tenant_id'] = sanitize_text_field($_POST['tenant_id'] ?? $settings['tenant_id']);
        $settings['site_id'] = sanitize_text_field($_POST['site_id'] ?? $settings['site_id']);
        $settings['bot_key'] = sanitize_text_field($_POST['bot_key'] ?? $settings['bot_key']);
        $settings['bot_name'] = sanitize_text_field($_POST['bot_name'] ?? $settings['bot_name']);
        $settings['widget_enabled'] = empty($_POST['widget_enabled']) ? '0' : '1';
        $settings['voice_enabled'] = empty($_POST['voice_enabled']) ? '0' : '1';
        $settings['primary_color'] = AiRep24Woo_Settings::sanitize_css_color_value($_POST['primary_color'] ?? '', $settings['primary_color']);
        $settings['background_color'] = AiRep24Woo_Settings::sanitize_css_color_value($_POST['background_color'] ?? '', $settings['background_color']);
        $settings['position'] = sanitize_key($_POST['position'] ?? $settings['position']);
        $settings['avatar_id'] = sanitize_key($_POST['avatar_id'] ?? $settings['avatar_id']);
        $settings['welcome_message'] = sanitize_textarea_field($_POST['welcome_message'] ?? $settings['welcome_message']);
        $settings['tone'] = sanitize_key($_POST['tone'] ?? $settings['tone']);

        AiRep24Woo_Settings::update($settings);

        if (AiRep24Woo_Settings::is_connected()) {
            $client = new AiRep24Woo_API_Client();
            $client->save_remote_config([
                'botName' => $settings['bot_name'],
                'widgetEnabled' => $settings['widget_enabled'] === '1',
                'voiceEnabled' => $settings['voice_enabled'] === '1',
                'primaryColor' => $settings['primary_color'],
                'backgroundColor' => $settings['background_color'],
                'position' => $settings['position'],
                'avatarId' => $settings['avatar_id'],
                'welcomeMessage' => $settings['welcome_message'],
                'tone' => $settings['tone'],
            ]);
        }

        wp_safe_redirect(admin_url('admin.php?page=airep24woo&saved=1'));
        exit;
    }

    public static function handle_sync()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('Permission denied.', 'airep24woo'));
        }
        check_admin_referer('airep24woo_sync');

        $settings = AiRep24Woo_Settings::get();
        $client = new AiRep24Woo_API_Client();
        $result = $client->sync_store(AiRep24Woo_Sync::build_store_payload());

        $settings['last_sync_at'] = current_time('mysql');
        if (is_wp_error($result)) {
            $settings['last_sync_status'] = $result->get_error_message();
        } else {
            $stored = isset($result['sync']['stored']) ? (int) $result['sync']['stored'] : 0;
            $settings['last_sync_status'] = sprintf(__('Synced %d knowledge items.', 'airep24woo'), $stored);
        }
        if (!is_wp_error($result) && isset($result['sitePalette'])) {
            $settings['site_palette'] = $result['sitePalette'];
        }
        AiRep24Woo_Settings::update($settings);

        wp_safe_redirect(admin_url('admin.php?page=airep24woo&tab=knowledge&synced=1'));
        exit;
    }

    public static function handle_reply()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('Permission denied.', 'airep24woo'));
        }
        check_admin_referer('airep24woo_reply');
        $external_id = sanitize_text_field($_POST['external_id'] ?? '');
        $text = sanitize_textarea_field($_POST['reply_text'] ?? '');
        if ($external_id && $text) {
            $client = new AiRep24Woo_API_Client();
            $client->send_human_reply($external_id, $text);
        }
        wp_safe_redirect(admin_url('admin.php?page=airep24woo&tab=chats&conversation=' . rawurlencode($external_id)));
        exit;
    }

    public static function handle_resolve()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('Permission denied.', 'airep24woo'));
        }
        check_admin_referer('airep24woo_resolve');
        $external_id = sanitize_text_field($_POST['external_id'] ?? '');
        if ($external_id) {
            $client = new AiRep24Woo_API_Client();
            $client->set_conversation_status($external_id, 'RESOLVED');
        }
        wp_safe_redirect(admin_url('admin.php?page=airep24woo&tab=chats'));
        exit;
    }

    public static function handle_forget()
    {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('Permission denied.', 'airep24woo'));
        }
        check_admin_referer('airep24woo_forget');
        $visitor_id = sanitize_text_field($_POST['visitor_id'] ?? '');
        if ($visitor_id) {
            $client = new AiRep24Woo_API_Client();
            $client->forget_visitor($visitor_id);
        }
        wp_safe_redirect(admin_url('admin.php?page=airep24woo&tab=memory'));
        exit;
    }

    public static function render()
    {
        if (!current_user_can('manage_woocommerce')) {
            return;
        }

        $settings = AiRep24Woo_Settings::get();
        $client = new AiRep24Woo_API_Client();
        $tab = sanitize_key($_GET['tab'] ?? 'assistant');
        $tabs = [
            'assistant' => __('Assistant', 'airep24woo'),
            'revenue' => __('Revenue & ROI', 'airep24woo'),
            'widget' => __('Widget', 'airep24woo'),
            'knowledge' => __('Knowledge', 'airep24woo'),
            'chats' => __('Live Chats', 'airep24woo'),
            'memory' => __('Memory', 'airep24woo'),
            'gaps' => __('Gaps', 'airep24woo'),
            'billing' => __('Billing', 'airep24woo'),
            'connection' => __('Connection', 'airep24woo'),
        ];
        ?>
        <div class="wrap airep24woo">
            <div class="airep24woo-hero">
                <div>
                    <p class="airep24woo-kicker">AiRep24 for WooCommerce</p>
                    <h1><?php esc_html_e('AI assistant control center', 'airep24woo'); ?></h1>
                    <p><?php esc_html_e('Configure the same assistant, widget, voice, knowledge sync, trial and billing flow from your WordPress admin.', 'airep24woo'); ?></p>
                </div>
                <div class="airep24woo-hero-actions">
                    <?php if (AiRep24Woo_Settings::is_connected()) : ?>
                        <a class="button button-primary airep24woo-primary" href="<?php echo esc_url($client->onboarding_url()); ?>" target="_blank" rel="noreferrer"><?php esc_html_e('Open AiRep24', 'airep24woo'); ?></a>
                    <?php else : ?>
                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                            <?php wp_nonce_field('airep24woo_connect'); ?>
                            <input type="hidden" name="action" value="airep24woo_connect" />
                            <button class="button button-primary airep24woo-primary" type="submit"><?php esc_html_e('Connect store', 'airep24woo'); ?></button>
                        </form>
                        <a class="button" href="<?php echo esc_url($client->onboarding_url()); ?>" target="_blank" rel="noreferrer"><?php esc_html_e('Create AiRep24 account', 'airep24woo'); ?></a>
                    <?php endif; ?>
                </div>
            </div>

            <nav class="nav-tab-wrapper">
                <?php foreach ($tabs as $key => $label) : ?>
                    <a class="nav-tab <?php echo $tab === $key ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url(admin_url('admin.php?page=airep24woo&tab=' . $key)); ?>">
                        <?php echo esc_html($label); ?>
                    </a>
                <?php endforeach; ?>
            </nav>

            <?php if (!AiRep24Woo_Settings::is_connected()) : ?>
                <div class="notice notice-warning inline">
                    <p><?php esc_html_e('Connect the store first. AiRep24 will create the assistant, scan products/pages/colors, and enable the storefront widget after a usable knowledge base is created.', 'airep24woo'); ?></p>
                </div>
            <?php endif; ?>

            <?php if ($tab === 'revenue') : ?>
                <?php self::render_revenue($settings, $client); ?>
            <?php elseif ($tab === 'knowledge') : ?>
                <?php self::render_knowledge($settings); ?>
            <?php elseif ($tab === 'chats') : ?>
                <?php self::render_chats($client); ?>
            <?php elseif ($tab === 'memory') : ?>
                <?php self::render_memory($client); ?>
            <?php elseif ($tab === 'gaps') : ?>
                <?php self::render_gaps($client); ?>
            <?php elseif ($tab === 'billing') : ?>
                <?php self::render_billing($settings, $client); ?>
            <?php else : ?>
                <?php self::render_settings_form($settings, $tab); ?>
            <?php endif; ?>
        </div>
        <?php
    }

    private static function render_settings_form(array $settings, $tab)
    {
        ?>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="airep24woo-card">
            <?php wp_nonce_field('airep24woo_save'); ?>
            <input type="hidden" name="action" value="airep24woo_save" />

            <?php if ($tab === 'connection') : ?>
                <?php self::field('api_base_url', __('AiRep24 API base URL', 'airep24woo'), $settings['api_base_url']); ?>
                <?php self::field('widget_base_url', __('Widget base URL', 'airep24woo'), $settings['widget_base_url']); ?>
                <?php self::field('connection_token', __('Connection token', 'airep24woo'), $settings['connection_token']); ?>
                <?php self::field('tenant_id', __('Tenant ID', 'airep24woo'), $settings['tenant_id']); ?>
                <?php self::field('site_id', __('Site ID', 'airep24woo'), $settings['site_id']); ?>
                <?php self::field('bot_key', __('Bot key', 'airep24woo'), $settings['bot_key']); ?>
            <?php elseif ($tab === 'widget') : ?>
                <?php self::checkbox('widget_enabled', __('Widget enabled', 'airep24woo'), $settings['widget_enabled']); ?>
                <?php self::checkbox('voice_enabled', __('Voice mode enabled', 'airep24woo'), $settings['voice_enabled']); ?>
                <?php self::field('primary_color', __('Primary color or gradient', 'airep24woo'), $settings['primary_color']); ?>
                <?php self::field('background_color', __('Background color or gradient', 'airep24woo'), $settings['background_color']); ?>
                <?php self::select('position', __('Position', 'airep24woo'), $settings['position'], [
                    'bottom-right' => __('Bottom right', 'airep24woo'),
                    'bottom-left' => __('Bottom left', 'airep24woo'),
                ]); ?>
                <?php self::render_palette($settings); ?>
            <?php else : ?>
                <?php self::field('bot_name', __('Assistant name', 'airep24woo'), $settings['bot_name']); ?>
                <?php self::select('avatar_id', __('Avatar', 'airep24woo'), $settings['avatar_id'], [
                    'anna' => 'Anna',
                    'mia' => 'Mia',
                    'luna' => 'Luna',
                    'sofia' => 'Sofia',
                    'elisa' => 'Elisa',
                ]); ?>
                <?php self::select('tone', __('Tone', 'airep24woo'), $settings['tone'], [
                    'friendly' => __('Friendly', 'airep24woo'),
                    'expert' => __('Expert', 'airep24woo'),
                    'concise' => __('Concise', 'airep24woo'),
                    'sales' => __('Sales focused', 'airep24woo'),
                ]); ?>
                <?php self::textarea('welcome_message', __('Welcome message', 'airep24woo'), $settings['welcome_message']); ?>
            <?php endif; ?>

            <p>
                <button class="button button-primary airep24woo-primary" type="submit"><?php esc_html_e('Save settings', 'airep24woo'); ?></button>
            </p>
        </form>
        <?php
    }

    private static function render_knowledge(array $settings)
    {
        ?>
        <section class="airep24woo-card">
            <h2><?php esc_html_e('Store knowledge sync', 'airep24woo'); ?></h2>
            <p><?php esc_html_e('Sync products, categories, prices, stock, pages and theme colors into AiRep24 knowledge.', 'airep24woo'); ?></p>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('airep24woo_sync'); ?>
                <input type="hidden" name="action" value="airep24woo_sync" />
                <button class="button button-primary airep24woo-primary" type="submit"><?php esc_html_e('Sync store now', 'airep24woo'); ?></button>
            </form>
            <dl class="airep24woo-meta">
                <dt><?php esc_html_e('Last sync', 'airep24woo'); ?></dt>
                <dd><?php echo esc_html($settings['last_sync_at'] ?: __('Never', 'airep24woo')); ?></dd>
                <dt><?php esc_html_e('Status', 'airep24woo'); ?></dt>
                <dd><?php echo esc_html($settings['last_sync_status'] ?: __('No sync yet.', 'airep24woo')); ?></dd>
            </dl>
            <?php self::render_palette($settings); ?>
        </section>
        <?php
    }

    private static function render_billing(array $settings, AiRep24Woo_API_Client $client)
    {
        $remote = AiRep24Woo_Settings::is_connected() ? $client->get_billing() : null;
        $billing = is_array($remote) && !empty($remote['billing']) ? $remote['billing'] : [];
        $limits = is_array($remote) && !empty($remote['limits']) ? $remote['limits'] : [];
        ?>
        <section class="airep24woo-card">
            <h2><?php esc_html_e('Plan & billing', 'airep24woo'); ?></h2>
            <p><?php esc_html_e('Trial and payment are handled by AiRep24 billing, so subscription limits stay consistent across Web, Shopify and WooCommerce.', 'airep24woo'); ?></p>
            <div class="airep24woo-plan-grid">
                <?php foreach (['starter' => '$49', 'growth' => '$129', 'scale' => '$249', 'max' => '$499'] as $plan => $price) : ?>
                    <article class="airep24woo-plan">
                        <h3><?php echo esc_html(ucfirst($plan)); ?></h3>
                        <strong><?php echo esc_html($price); ?></strong>
                        <a class="button" href="<?php echo esc_url($client->checkout_url($plan)); ?>" target="_blank" rel="noreferrer">
                            <?php esc_html_e('Start trial / choose plan', 'airep24woo'); ?>
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
            <dl class="airep24woo-meta">
                <dt><?php esc_html_e('Current plan', 'airep24woo'); ?></dt>
                <dd><?php echo esc_html(($billing['plan'] ?? $settings['plan']) ?: __('Not connected', 'airep24woo')); ?></dd>
                <dt><?php esc_html_e('Status', 'airep24woo'); ?></dt>
                <dd><?php echo esc_html(($billing['status'] ?? $settings['plan_status']) ?: __('Unknown', 'airep24woo')); ?></dd>
                <dt><?php esc_html_e('AI answers/month', 'airep24woo'); ?></dt>
                <dd><?php echo esc_html($billing['monthlyCredits'] ?? $limits['monthlyCredits'] ?? '-'); ?></dd>
                <dt><?php esc_html_e('Knowledge pages/site', 'airep24woo'); ?></dt>
                <dd><?php echo esc_html($limits['pageScanLimit'] ?? '-'); ?></dd>
            </dl>
        </section>
        <?php
    }

    private static function render_chats(AiRep24Woo_API_Client $client)
    {
        $active = AiRep24Woo_Settings::is_connected() ? $client->list_conversations('ACTIVE') : [];
        $conversations = is_array($active) ? ($active['conversations'] ?? []) : [];
        $selected_id = sanitize_text_field($_GET['conversation'] ?? ($conversations[0]['externalId'] ?? ''));
        $messages_payload = $selected_id ? $client->get_conversation_messages($selected_id) : [];
        $messages = is_array($messages_payload) ? ($messages_payload['messages'] ?? []) : [];
        ?>
        <section class="airep24woo-grid">
            <div class="airep24woo-card">
                <h2><?php esc_html_e('Live chats', 'airep24woo'); ?></h2>
                <p><?php esc_html_e('Recent active storefront conversations. Open a thread to reply manually or resolve it.', 'airep24woo'); ?></p>
                <div class="airep24woo-list">
                    <?php if (empty($conversations)) : ?>
                        <p><?php esc_html_e('No active conversations yet.', 'airep24woo'); ?></p>
                    <?php endif; ?>
                    <?php foreach ($conversations as $conversation) : ?>
                        <?php $external = $conversation['externalId'] ?? ''; ?>
                        <a class="airep24woo-list-item <?php echo $selected_id === $external ? 'is-selected' : ''; ?>" href="<?php echo esc_url(admin_url('admin.php?page=airep24woo&tab=chats&conversation=' . rawurlencode($external))); ?>">
                            <strong><?php echo esc_html($conversation['visitorId'] ?? $external); ?></strong>
                            <span><?php echo esc_html($conversation['lastMessage']['content'] ?? __('No messages yet.', 'airep24woo')); ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="airep24woo-card">
                <h2><?php esc_html_e('Conversation', 'airep24woo'); ?></h2>
                <div class="airep24woo-thread">
                    <?php if (!$selected_id) : ?>
                        <p><?php esc_html_e('Select a conversation.', 'airep24woo'); ?></p>
                    <?php endif; ?>
                    <?php foreach ($messages as $message) : ?>
                        <div class="airep24woo-bubble is-<?php echo esc_attr($message['role'] ?? 'user'); ?>">
                            <strong><?php echo esc_html($message['role'] ?? 'message'); ?></strong>
                            <p><?php echo esc_html($message['content'] ?? ''); ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php if ($selected_id) : ?>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" class="airep24woo-reply">
                        <?php wp_nonce_field('airep24woo_reply'); ?>
                        <input type="hidden" name="action" value="airep24woo_reply" />
                        <input type="hidden" name="external_id" value="<?php echo esc_attr($selected_id); ?>" />
                        <textarea name="reply_text" rows="3" placeholder="<?php esc_attr_e('Type a manual reply...', 'airep24woo'); ?>"></textarea>
                        <button class="button button-primary airep24woo-primary" type="submit"><?php esc_html_e('Send reply', 'airep24woo'); ?></button>
                    </form>
                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                        <?php wp_nonce_field('airep24woo_resolve'); ?>
                        <input type="hidden" name="action" value="airep24woo_resolve" />
                        <input type="hidden" name="external_id" value="<?php echo esc_attr($selected_id); ?>" />
                        <button class="button" type="submit"><?php esc_html_e('Mark resolved', 'airep24woo'); ?></button>
                    </form>
                <?php endif; ?>
            </div>
        </section>
        <?php
    }

    private static function render_memory(AiRep24Woo_API_Client $client)
    {
        $payload = AiRep24Woo_Settings::is_connected() ? $client->list_memory() : [];
        $profiles = is_array($payload) ? ($payload['profiles'] ?? []) : [];
        ?>
        <section class="airep24woo-card">
            <h2><?php esc_html_e('Visitor memory', 'airep24woo'); ?></h2>
            <p><?php esc_html_e('Consent-based visitor preferences and recent interests saved for this assistant.', 'airep24woo'); ?></p>
            <div class="airep24woo-table">
                <?php foreach ($profiles as $profile) : ?>
                    <article>
                        <strong><?php echo esc_html($profile['visitorId'] ?? 'Visitor'); ?></strong>
                        <p><?php echo esc_html($profile['memorySummary'] ?? ''); ?></p>
                        <code><?php echo esc_html(wp_json_encode($profile['preferences'] ?? [])); ?></code>
                        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                            <?php wp_nonce_field('airep24woo_forget'); ?>
                            <input type="hidden" name="action" value="airep24woo_forget" />
                            <input type="hidden" name="visitor_id" value="<?php echo esc_attr($profile['visitorId'] ?? ''); ?>" />
                            <button class="button" type="submit"><?php esc_html_e('Forget visitor', 'airep24woo'); ?></button>
                        </form>
                    </article>
                <?php endforeach; ?>
                <?php if (empty($profiles)) : ?>
                    <p><?php esc_html_e('No visitor memory yet.', 'airep24woo'); ?></p>
                <?php endif; ?>
            </div>
        </section>
        <?php
    }

    private static function render_gaps(AiRep24Woo_API_Client $client)
    {
        $payload = AiRep24Woo_Settings::is_connected() ? $client->list_knowledge_gaps() : [];
        $gaps = is_array($payload) ? ($payload['gaps'] ?? []) : [];
        ?>
        <section class="airep24woo-card">
            <h2><?php esc_html_e('Conversation gaps', 'airep24woo'); ?></h2>
            <p><?php esc_html_e('Questions from real chats that exposed missing or weak store knowledge.', 'airep24woo'); ?></p>
            <div class="airep24woo-table">
                <?php foreach ($gaps as $gap) : ?>
                    <article>
                        <strong><?php echo esc_html($gap['title'] ?? __('Knowledge gap', 'airep24woo')); ?></strong>
                        <p><?php echo esc_html($gap['detail'] ?? ''); ?></p>
                        <span><?php echo esc_html(($gap['category'] ?? '') . ' · ' . ($gap['occurrences'] ?? 1) . 'x'); ?></span>
                    </article>
                <?php endforeach; ?>
                <?php if (empty($gaps)) : ?>
                    <p><?php esc_html_e('No open gaps yet.', 'airep24woo'); ?></p>
                <?php endif; ?>
            </div>
        </section>
        <?php
    }

    private static function render_palette(array $settings)
    {
        $palette = $settings['site_palette'];
        if (empty($palette['colors']) && empty($palette['gradients'])) {
            return;
        }
        ?>
        <div class="airep24woo-palette">
            <h3><?php esc_html_e('Recommended store colors', 'airep24woo'); ?></h3>
            <div class="airep24woo-swatches">
                <?php foreach ($palette['colors'] as $color) : ?>
                    <?php $value = is_array($color) ? ($color['value'] ?? '') : $color; ?>
                    <?php if (!$value) continue; ?>
                    <button type="button" class="airep24woo-swatch" title="<?php echo esc_attr($value); ?>" data-airep24-color="<?php echo esc_attr($value); ?>" style="background: <?php echo esc_attr($value); ?>"></button>
                <?php endforeach; ?>
                <?php foreach ($palette['gradients'] as $gradient) : ?>
                    <?php $value = is_array($gradient) ? ($gradient['value'] ?? '') : $gradient; ?>
                    <?php if (!$value) continue; ?>
                    <button type="button" class="airep24woo-swatch airep24woo-gradient" title="<?php echo esc_attr($value); ?>" data-airep24-color="<?php echo esc_attr($value); ?>" style="background: <?php echo esc_attr($value); ?>"></button>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    private static function field($name, $label, $value, $type = 'text')
    {
        ?>
        <label class="airep24woo-field">
            <span><?php echo esc_html($label); ?></span>
            <input type="<?php echo esc_attr($type); ?>" name="<?php echo esc_attr($name); ?>" value="<?php echo esc_attr($value); ?>" />
        </label>
        <?php
    }

    private static function render_revenue(array $settings, AiRep24Woo_API_Client $client)
    {
        $days = isset($_GET['days']) && in_array((int) $_GET['days'], [7, 30, 90], true) ? (int) $_GET['days'] : 30;
        $currency = function_exists('get_woocommerce_currency') ? get_woocommerce_currency() : 'USD';
        $since = gmdate('Y-m-d', time() - ($days * 86400));

        $orders_count = 0;
        $store_revenue = 0.0;
        $attributed_orders = [];

        if (function_exists('wc_get_orders')) {
            $orders = wc_get_orders([
                'limit' => 250,
                'status' => ['wc-processing', 'wc-completed', 'wc-on-hold'],
                'date_created' => '>=' . $since,
                'orderby' => 'date',
                'order' => 'DESC',
            ]);
            foreach ($orders as $order) {
                $orders_count++;
                $total = (float) $order->get_total();
                $store_revenue += $total;
                $sid = $order->get_meta('_airep24_session', true);
                if (!empty($sid)) {
                    $items = [];
                    foreach ($order->get_items() as $item) {
                        $items[] = $item->get_name() . ($item->get_quantity() > 1 ? ' ×' . $item->get_quantity() : '');
                    }
                    $attributed_orders[] = [
                        'id' => (string) $order->get_id(),
                        'name' => '#' . $order->get_order_number(),
                        'createdAt' => $order->get_date_created() ? $order->get_date_created()->date('c') : gmdate('c'),
                        'financialStatus' => strtoupper($order->get_status()),
                        'amount' => $total,
                        'currencyCode' => $order->get_currency() ?: $currency,
                        'itemsSummary' => implode(', ', array_slice($items, 0, 2)) . (count($items) > 2 ? ' +' . (count($items) - 2) : ''),
                        'sessionId' => (string) $sid,
                        'source' => 'direct_cart_tag',
                    ];
                }
            }
        }

        $store_aov = $orders_count > 0 ? round($store_revenue / $orders_count) : 0;
        $store_snapshot = [
            'ordersCount' => $orders_count,
            'estimatedRevenue' => (int) round($store_revenue),
            'aov' => (int) $store_aov,
            'abandonedCount' => 0,
            'abandonedRevenue' => 0,
            'checkoutCompletionPct' => null,
        ];

        $remote_report = null;
        if (AiRep24Woo_Settings::is_connected()) {
            $client->sync_revenue_snapshot([
                'days' => $days,
                'currencyCode' => $currency,
                'store' => $store_snapshot,
                'attributedOrders' => $attributed_orders,
            ]);
            $res = $client->get_revenue($days);
            if (!is_wp_error($res) && !empty($res['report'])) {
                $remote_report = $res['report'];
            }
        }

        $ai = $remote_report['ai'] ?? [
            'totalConversations' => 0,
            'autonomousConversations' => 0,
            'autonomyRatePct' => null,
            'attributedOrdersCount' => count($attributed_orders),
            'attributedRevenue' => (int) round(array_sum(array_column($attributed_orders, 'amount'))),
            'attributedAov' => null,
            'aovLiftPct' => null,
            'chatConversionPct' => null,
            'roiMultiple' => null,
            'singleOrderPayback' => $store_aov > 0 ? round($store_aov / 49, 1) : null,
            'widgetEvents' => ['productClicks' => 0, 'addToCarts' => 0],
        ];
        $plan = $remote_report['plan'] ?? [
            'label' => ucfirst((string) ($settings['plan'] ?? 'Starter')),
            'benchmarkPlanPriceUsd' => 49,
            'remainingReplies' => 0,
            'monthlyAllowance' => 0,
        ];
        $remaining_pct = !empty($plan['monthlyAllowance']) ? (int) min(100, max(0, round(($plan['remainingReplies'] / $plan['monthlyAllowance']) * 100))) : 0;
        $funnel_max = max(1, (int) $ai['totalConversations'], (int) ($ai['widgetEvents']['productClicks'] ?? 0), (int) ($ai['widgetEvents']['addToCarts'] ?? 0), (int) $ai['attributedOrdersCount']);
        $funnel_steps = [
            ['1. Storefront AI chats', (int) $ai['totalConversations'], '#4f46e5', 'Shoppers who started a conversation'],
            ['2. Product interactions in chat', (int) ($ai['widgetEvents']['productClicks'] ?? 0), '#0284c7', 'Clicks on recommended product cards'],
            ['3. Added to cart from chat', (int) ($ai['widgetEvents']['addToCarts'] ?? 0), '#d97706', 'Items added via AI assistant'],
            ['4. Paid orders attributed to AI', (int) $ai['attributedOrdersCount'], '#16a34a', 'Matched via _airep24_session order meta'],
        ];
        $fmt = function ($n) use ($currency) {
            return $currency . ' ' . number_format((float) $n, 0, '.', ',');
        };
        ?>
        <div style="display:grid;gap:18px;margin-top:16px;">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
                <div>
                    <h2 style="margin:0;"><?php esc_html_e('Revenue & ROI', 'airep24woo'); ?></h2>
                    <p class="description" style="margin:4px 0 0;"><?php esc_html_e('Live WooCommerce sales attribution, AI sales funnel, and unit economics (synced with AiRep24 mobile apps).', 'airep24woo'); ?></p>
                </div>
                <div style="display:flex;gap:8px;">
                    <?php foreach ([7, 30, 90] as $d) : ?>
                        <a class="button <?php echo $days === $d ? 'button-primary' : ''; ?>" href="<?php echo esc_url(admin_url('admin.php?page=airep24woo&tab=revenue&days=' . $d)); ?>">
                            <?php echo esc_html(sprintf(__('Last %d days', 'airep24woo'), $d)); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:14px;">
                <div style="padding:18px 20px;border-radius:14px;background:linear-gradient(135deg,#f0fdf4,#dcfce7);border:1.5px solid #86efac;">
                    <div style="font-size:12px;color:#166534;font-weight:600;"><?php esc_html_e('AI Attributed Revenue', 'airep24woo'); ?></div>
                    <div style="font-size:28px;font-weight:800;color:#14532d;margin:6px 0;"><?php echo esc_html($fmt($ai['attributedRevenue'])); ?></div>
                    <div style="font-size:12px;color:#15803d;">
                        <?php echo !empty($ai['attributedOrdersCount']) ? esc_html($ai['attributedOrdersCount'] . ' attributed orders') : (!empty($ai['singleOrderPayback']) ? esc_html('1 order = ' . $ai['singleOrderPayback'] . '× payback') : esc_html__('Ready for first tagged order', 'airep24woo')); ?>
                    </div>
                </div>
                <div style="padding:18px 20px;border-radius:14px;background:#fff;border:1px solid #e2e8f0;">
                    <div style="font-size:12px;color:#64748b;font-weight:600;"><?php esc_html_e('Store AOV', 'airep24woo'); ?></div>
                    <div style="font-size:28px;font-weight:800;color:#0f172a;margin:6px 0;"><?php echo esc_html($fmt($store_aov)); ?></div>
                    <div style="font-size:12px;color:#64748b;"><?php echo esc_html(sprintf(__('Across %d orders (%dd)', 'airep24woo'), $orders_count, $days)); ?></div>
                </div>
                <div style="padding:18px 20px;border-radius:14px;background:linear-gradient(135deg,#eef2ff,#e0e7ff);border:1px solid #c7d2fe;">
                    <div style="font-size:12px;color:#3730a3;font-weight:600;"><?php esc_html_e('Storefront AI Chats', 'airep24woo'); ?></div>
                    <div style="font-size:28px;font-weight:800;color:#1e1b4b;margin:6px 0;"><?php echo esc_html((string) $ai['totalConversations']); ?></div>
                    <div style="font-size:12px;color:#4338ca;"><?php echo esc_html($ai['autonomyRatePct'] !== null ? ($ai['autonomyRatePct'] . '% autonomous') : __('Waiting for chats', 'airep24woo')); ?></div>
                </div>
                <div style="padding:18px 20px;border-radius:14px;background:linear-gradient(135deg,#fffbeb,#fef3c7);border:1px solid #fde68a;">
                    <div style="font-size:12px;color:#92400e;font-weight:600;"><?php echo esc_html(sprintf(__('Store Revenue (%dd)', 'airep24woo'), $days)); ?></div>
                    <div style="font-size:28px;font-weight:800;color:#78350f;margin:6px 0;"><?php echo esc_html($fmt($store_revenue)); ?></div>
                    <div style="font-size:12px;color:#b45309;"><?php echo esc_html($plan['label']); ?></div>
                </div>
            </div>

            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(320px,1fr));gap:16px;">
                <div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px;">
                    <h3 style="margin:0 0 14px;"><?php esc_html_e('AI Sales Funnel', 'airep24woo'); ?></h3>
                    <div style="display:grid;gap:14px;">
                        <?php foreach ($funnel_steps as $step) :
                            $pct = $ai['totalConversations'] > 0 ? round(($step[1] / $ai['totalConversations']) * 100) : 0;
                            $w = $step[1] > 0 ? max(6, round(($step[1] / $funnel_max) * 100)) : 0;
                        ?>
                            <div>
                                <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:4px;">
                                    <strong><?php echo esc_html($step[0]); ?></strong>
                                    <span><strong><?php echo esc_html((string) $step[1]); ?></strong> <span style="color:#64748b;"><?php echo esc_html($pct . '%'); ?></span></span>
                                </div>
                                <div style="height:10px;border-radius:999px;background:#f1f5f9;overflow:hidden;">
                                    <div style="width:<?php echo esc_attr($w . '%'); ?>;height:100%;background:<?php echo esc_attr($step[2]); ?>;border-radius:999px;"></div>
                                </div>
                                <div style="font-size:12px;color:#64748b;margin-top:3px;"><?php echo esc_html($step[3]); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px;">
                    <h3 style="margin:0 0 14px;"><?php esc_html_e('Store Baseline & Unit Economics', 'airep24woo'); ?></h3>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                        <div style="padding:14px;border-radius:12px;background:#f8fafc;border:1px solid #e2e8f0;">
                            <div style="font-size:12px;color:#64748b;"><?php esc_html_e('Orders', 'airep24woo'); ?></div>
                            <div style="font-size:22px;font-weight:800;"><?php echo esc_html((string) $orders_count); ?></div>
                        </div>
                        <div style="padding:14px;border-radius:12px;background:#f0fdf4;border:1px solid #bbf7d0;">
                            <div style="font-size:12px;color:#166534;"><?php esc_html_e('1-Order Payback', 'airep24woo'); ?></div>
                            <div style="font-size:22px;font-weight:800;color:#14532d;"><?php echo esc_html(!empty($ai['singleOrderPayback']) ? ($ai['singleOrderPayback'] . '×') : '—'); ?></div>
                        </div>
                        <div style="grid-column:1 / -1;padding:14px;border-radius:12px;background:#f8fafc;border:1px solid #e2e8f0;">
                            <div style="display:flex;justify-content:space-between;margin-bottom:6px;font-size:13px;">
                                <strong><?php esc_html_e('AI replies remaining', 'airep24woo'); ?></strong>
                                <strong><?php echo esc_html($plan['remainingReplies'] . ' / ' . $plan['monthlyAllowance'] . ' (' . $remaining_pct . '%)'); ?></strong>
                            </div>
                            <div style="height:8px;border-radius:999px;background:#e2e8f0;overflow:hidden;">
                                <div style="width:<?php echo esc_attr($remaining_pct . '%'); ?>;height:100%;background:<?php echo $remaining_pct > 50 ? '#16a34a' : ($remaining_pct > 20 ? '#f59e0b' : '#dc2626'); ?>;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px;">
                <h3 style="margin:0 0 12px;"><?php esc_html_e('Directly Attributed Orders', 'airep24woo'); ?></h3>
                <?php if (!empty($attributed_orders)) : ?>
                    <table class="widefat striped">
                        <thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Status</th><th style="text-align:right;">Total</th></tr></thead>
                        <tbody>
                        <?php foreach ($attributed_orders as $ord) : ?>
                            <tr>
                                <td><strong><?php echo esc_html($ord['name']); ?></strong></td>
                                <td><?php echo esc_html(substr($ord['createdAt'], 0, 10)); ?></td>
                                <td><?php echo esc_html($ord['itemsSummary'] ?: '—'); ?></td>
                                <td><?php echo esc_html($ord['financialStatus']); ?></td>
                                <td style="text-align:right;"><strong><?php echo esc_html($fmt($ord['amount'])); ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else : ?>
                    <p class="description"><?php esc_html_e('No direct-tagged orders yet in this period. Orders linked via _airep24_session will appear here automatically.', 'airep24woo'); ?></p>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    private static function textarea($name, $label, $value)
    {
        ?>
        <label class="airep24woo-field">
            <span><?php echo esc_html($label); ?></span>
            <textarea name="<?php echo esc_attr($name); ?>" rows="4"><?php echo esc_textarea($value); ?></textarea>
        </label>
        <?php
    }

    private static function checkbox($name, $label, $value)
    {
        ?>
        <label class="airep24woo-check">
            <input type="checkbox" name="<?php echo esc_attr($name); ?>" value="1" <?php checked($value, '1'); ?> />
            <span><?php echo esc_html($label); ?></span>
        </label>
        <?php
    }

    private static function select($name, $label, $value, array $options)
    {
        ?>
        <label class="airep24woo-field">
            <span><?php echo esc_html($label); ?></span>
            <select name="<?php echo esc_attr($name); ?>">
                <?php foreach ($options as $key => $optionLabel) : ?>
                    <option value="<?php echo esc_attr($key); ?>" <?php selected($value, $key); ?>><?php echo esc_html($optionLabel); ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <?php
    }
}
