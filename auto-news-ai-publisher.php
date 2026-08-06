<?php
/**
 * Plugin Name: Auto News AI Publisher
 * Plugin URI:  https://11cimedia.com
 * Description: Extrae noticias de fuentes RSS/Periódicos digitales, parafrasea el contenido con IA (Gemini/OpenAI) e inserta fotografías reales/periodísticas HD automáticamente para tu periódico digital.
 * Version:     1.2.0
 * Author:      11cimedia.com
 * Author URI:  https://11cimedia.com
 * Text Domain: auto-news-ai
 */

if (!defined('ABSPATH')) {
    exit; // Salir si se accede directamente
}

define('ANAI_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('ANAI_PLUGIN_URL', plugin_dir_url(__FILE__));
define('ANAI_VERSION', '1.2.0');

// Cargar clases requeridas
require_once ANAI_PLUGIN_DIR . 'includes/class-scraper.php';
require_once ANAI_PLUGIN_DIR . 'includes/class-ai-rewriter.php';
require_once ANAI_PLUGIN_DIR . 'includes/class-image-generator.php';
require_once ANAI_PLUGIN_DIR . 'includes/class-publisher.php';
require_once ANAI_PLUGIN_DIR . 'includes/class-scheduler.php';
require_once ANAI_PLUGIN_DIR . 'admin/class-admin-settings.php';

/**
 * Inicializador principal del plugin
 */
class Auto_News_AI_Publisher {

    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Inicializar componentes de administración
        if (is_admin()) {
            new ANAI_Admin_Settings();
        }

        // Inicializar Scheduler (WP Cron)
        new ANAI_Scheduler();

        // Registrar hooks de activación y desactivación
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }

    public function activate() {
        // Crear opciones por defecto si no existen
        if (!get_option('anai_sources')) {
            $default_sources = array(
                'https://feeds.elpais.com/mrss-s/pages/ep/site/elpais.com/portada',
                'https://www.bbc.com/mundo/index.xml',
                'https://cnnespanol.cnn.com/feed/'
            );
            update_option('anai_sources', implode("\n", $default_sources));
        }

        if (!get_option('anai_ai_provider')) {
            update_option('anai_ai_provider', 'gemini');
        }

        if (!get_option('anai_post_status')) {
            update_option('anai_post_status', 'draft'); // 'draft' por defecto para seguridad AdSense
        }

        if (!get_option('anai_processed_urls')) {
            update_option('anai_processed_urls', array());
        }

        // Programar cron job
        ANAI_Scheduler::schedule_cron();
    }

    public function deactivate() {
        ANAI_Scheduler::clear_cron();
    }
}

// Arrancar el plugin
function run_auto_news_ai_publisher() {
    return Auto_News_AI_Publisher::get_instance();
}
run_auto_news_ai_publisher();
