<?php
if (!defined('ABSPATH')) {
    exit;
}

class ANAI_Scheduler {

    public function __construct() {
        add_action('anai_cron_auto_publish_event', array($this, 'execute_scheduled_publishing'));
    }

    /**
     * Programa el evento WP Cron según la frecuencia configurada
     */
    public static function schedule_cron() {
        if (!wp_next_scheduled('anai_cron_auto_publish_event')) {
            $frequency = get_option('anai_cron_frequency', 'hourly');
            wp_schedule_event(time(), $frequency, 'anai_cron_auto_publish_event');
        }
    }

    /**
     * Cancela el evento WP Cron
     */
    public static function clear_cron() {
        $timestamp = wp_next_scheduled('anai_cron_auto_publish_event');
        if ($timestamp) {
            wp_unschedule_event($timestamp, 'anai_cron_auto_publish_event');
        }
    }

    /**
     * Función que ejecuta el Cron automátizado
     */
    public function execute_scheduled_publishing() {
        $publisher = new ANAI_Publisher();
        $limit = intval(get_option('anai_articles_per_run', 1));
        if ($limit < 1) {
            $limit = 1;
        }
        $publisher->process_and_publish_news($limit);
    }
}
