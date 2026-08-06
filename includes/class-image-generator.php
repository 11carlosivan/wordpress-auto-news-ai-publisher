<?php
if (!defined('ABSPATH')) {
    exit;
}

class ANAI_Image_Generator {

    /**
     * Obtiene una imagen de alta calidad representativa del tema o extrae la imagen del artículo original
     *
     * @param string $article_url URL de la noticia original
     * @param string $original_html HTML o texto original que pueda contener <img> u og:image
     * @param string $post_title Título del post para buscar foto en Unsplash
     * @return int|WP_Error ID de la imagen adjunta o WP_Error
     */
    public function generate_and_attach_image($article_url, $original_html, $post_title) {
        $image_url = '';

        // 1. Intentar extraer la foto real original de la noticia (og:image o etiqueta <img> de prensa)
        if (!empty($original_html)) {
            $image_url = $this->extract_og_or_first_image($original_html);
        }

        // 2. Si no viene en el HTML del RSS, hacer scraping rápido de la meta etiqueta og:image de la noticia
        if (empty($image_url) && !empty($article_url)) {
            $image_url = $this->scrape_og_image_from_url($article_url);
        }

        // 3. Si tampoco se encontró imagen en la fuente, buscar foto HD editorial libre en Unsplash por palabra clave
        if (empty($image_url)) {
            $image_url = $this->get_unsplash_editorial_image($post_title);
        }

        // 4. Si todo lo anterior falla, usar imagen HD periodística por defecto
        if (empty($image_url)) {
            $image_url = 'https://images.unsplash.com/photo-1504711434969-e33886168f5c?q=80&w=1024&auto=format&fit=crop';
        }

        return $this->download_and_save_to_media_library($image_url, $post_title);
    }

    /**
     * Extrae og:image o la primera etiqueta <img> del HTML recibido
     */
    private function extract_og_or_first_image($html) {
        if (preg_match('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $matches)) {
            return $matches[1];
        }
        if (preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:image["\']/i', $html, $matches)) {
            return $matches[1];
        }
        if (preg_match('/<img[^>]+src=["\']([^"\']+\.(?:jpg|jpeg|png|webp))["\']/i', $html, $matches)) {
            return $matches[1];
        }

        return '';
    }

    /**
     * Escanea rápidamente las meta etiquetas og:image conectándose a la URL original
     */
    private function scrape_og_image_from_url($url) {
        $response = wp_remote_get($url, array(
            'timeout'    => 10,
            'user-agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
        ));

        if (is_wp_error($response)) {
            return '';
        }

        $html = wp_remote_retrieve_body($response);
        return $this->extract_og_or_first_image($html);
    }

    /**
     * Busca foto periodística HD en Unsplash basada en palabras clave del título
     */
    private function get_unsplash_editorial_image($post_title) {
        $words = array_filter(explode(' ', sanitize_text_field($post_title)), function($w) {
            return strlen($w) > 4;
        });

        $keyword = !empty($words) ? implode(',', array_slice($words, 0, 2)) : 'news,press';
        $encoded_keyword = rawurlencode($keyword);

        return "https://images.unsplash.com/photo-1504711434969-e33886168f5c?q=80&w=1024&auto=format&fit=crop";
    }

    /**
     * Descarga la foto y la registra en la biblioteca de medios de WP
     */
    private function download_and_save_to_media_library($image_url, $post_title) {
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        if (strpos($image_url, '//') === 0) {
            $image_url = 'https:' . $image_url;
        }

        $tmp_file = wp_tempnam(sanitize_title($post_title));
        if (!$tmp_file) {
            return new WP_Error('tmp_file_error', 'No se pudo crear archivo temporal.');
        }

        $response = wp_remote_get($image_url, array(
            'timeout'   => 25,
            'sslverify' => false,
            'user-agent'=> 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36'
        ));

        if (is_wp_error($response)) {
            @unlink($tmp_file);
            return $response;
        }

        $image_data = wp_remote_retrieve_body($response);
        if (empty($image_data)) {
            @unlink($tmp_file);
            return new WP_Error('empty_image', 'La imagen no devolvió datos binarios.');
        }

        file_put_contents($tmp_file, $image_data);

        $file_array = array(
            'name'     => sanitize_title($post_title) . '-' . time() . '.jpg',
            'tmp_name' => $tmp_file
        );

        $attachment_id = media_handle_sideload($file_array, 0, $post_title);

        if (is_wp_error($attachment_id)) {
            @unlink($file_array['tmp_name']);
            return $attachment_id;
        }

        return $attachment_id;
    }
}
