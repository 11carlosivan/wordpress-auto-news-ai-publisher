<?php
if (!defined('ABSPATH')) {
    exit;
}

class ANAI_Scraper {

    /**
     * Obtiene artículos no procesados de la lista de fuentes RSS configuradas
     *
     * @param int $limit Número máximo de artículos a extraer en cada ejecución
     * @return array
     */
    public function get_unprocessed_articles($limit = 3) {
        $sources_raw = get_option('anai_sources', '');
        $sources = array_filter(array_map('trim', explode("\n", $sources_raw)));
        $processed_urls = get_option('anai_processed_urls', array());

        if (empty($sources)) {
            return array();
        }

        if (!is_array($processed_urls)) {
            $processed_urls = array();
        }

        $articles = array();

        // Cargar funcionalidad RSS nativa de WordPress
        if (!function_exists('fetch_feed')) {
            include_once ABSPATH . WPINC . '/feed.php';
        }

        foreach ($sources as $source_url) {
            if (count($articles) >= $limit) {
                break;
            }

            $rss = fetch_feed($source_url);

            if (is_wp_error($rss)) {
                continue;
            }

            $maxitems = $rss->get_item_quantity(5);
            $rss_items = $rss->get_items(0, $maxitems);

            foreach ($rss_items as $item) {
                if (count($articles) >= $limit) {
                    break;
                }

                $permalink = $item->get_permalink();

                // Verificar si ya procesamos esta noticia previamente
                if (in_array(md5($permalink), $processed_urls)) {
                    continue;
                }

                $title = $item->get_title();
                $content = $item->get_content();
                if (empty($content)) {
                    $content = $item->get_description();
                }

                // Limpiar etiquetas de HTML básicas para entregarlo limpio a la IA
                $clean_content = wp_strip_all_tags($content);

                // Si el contenido es muy corto, intentamos extraer el texto del artículo original
                if (strlen($clean_content) < 300) {
                    $scraped_text = $this->scrape_full_article_body($permalink);
                    if (!empty($scraped_text)) {
                        $clean_content = $scraped_text;
                    }
                }

                if (!empty($title) && strlen($clean_content) > 100) {
                    $articles[] = array(
                        'url'          => $permalink,
                        'url_hash'     => md5($permalink),
                        'original_title' => $title,
                        'original_content' => $clean_content,
                        'date'         => $item->get_date('Y-m-d H:i:s'),
                    );
                }
            }
        }

        return $articles;
    }

    /**
     * Intenta extraer el texto del cuerpo principal de una página web en caso de que el RSS solo entregue un resumen corto
     */
    private function scrape_full_article_body($url) {
        $response = wp_remote_get($url, array(
            'timeout' => 10,
            'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/115.0.0.0 Safari/537.36'
        ));

        if (is_wp_error($response)) {
            return '';
        }

        $html = wp_remote_retrieve_body($response);
        if (empty($html)) {
            return '';
        }

        // Extraer párrafos <p>
        preg_match_all('/<p[^>]*>(.*?)<\/p>/is', $html, $matches);
        if (!empty($matches[1])) {
            $paragraphs = array_map('strip_tags', $matches[1]);
            // Filtrar párrafos muy cortos (menú, pie de página)
            $valid_paragraphs = array_filter($paragraphs, function($p) {
                return strlen(trim($p)) > 40;
            });

            return implode("\n\n", $valid_paragraphs);
        }

        return '';
    }
}
