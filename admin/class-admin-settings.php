<?php
if (!defined('ABSPATH')) {
    exit;
}

class ANAI_Admin_Settings {

    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_action('admin_action_anai_manual_run', array($this, 'handle_manual_run'));
    }

    public function add_admin_menu() {
        add_menu_page(
            'Auto News AI',
            'Auto News AI',
            'manage_options',
            'auto-news-ai-settings',
            array($this, 'render_settings_page'),
            'dashicons-newspaper',
            6
        );
    }

    public function register_settings() {
        register_setting('anai_settings_group', 'anai_sources');
        register_setting('anai_settings_group', 'anai_ai_provider');
        register_setting('anai_settings_group', 'anai_ai_api_key');
        register_setting('anai_settings_group', 'anai_image_provider');
        register_setting('anai_settings_group', 'anai_image_api_key');
        register_setting('anai_settings_group', 'anai_post_status');
        register_setting('anai_settings_group', 'anai_cron_frequency');
        register_setting('anai_settings_group', 'anai_default_category');
        register_setting('anai_settings_group', 'anai_selected_categories');
        register_setting('anai_settings_group', 'anai_articles_per_run');
    }

    public function render_settings_page() {
        require_once ANAI_PLUGIN_DIR . 'admin/views/settings-page.php';
    }

    public function handle_manual_run() {
        if (!current_user_can('manage_options')) {
            wp_die('No tienes permisos suficientes.');
        }

        check_admin_referer('anai_manual_run_action', 'anai_manual_run_nonce');

        $publisher = new ANAI_Publisher();
        $result = $publisher->process_and_publish_news(1);

        $status = ($result['success'] > 0) ? 'success' : 'error';
        $message = "Procesadas: {$result['processed']} | Éxito: {$result['success']}";

        if (!empty($result['errors'])) {
            $message .= ' | Errores: ' . implode(', ', $result['errors']);
        }

        wp_redirect(add_query_arg(array(
            'page' => 'auto-news-ai-settings',
            'anai_msg_type' => $status,
            'anai_msg' => urlencode($message)
        ), admin_url('admin.php')));
        exit;
    }
}
