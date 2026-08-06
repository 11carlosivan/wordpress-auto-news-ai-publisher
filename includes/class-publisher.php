<?php
if (!defined('ABSPATH')) {
    exit;
}

class ANAI_Publisher {

    private $scraper;
    private $rewriter;
    private $image_generator;

    public function __construct() {
        $this->scraper = new ANAI_Scraper();
        $this->rewriter = new ANAI_AI_Rewriter();
        $this->image_generator = new ANAI_Image_Generator();
    }

    /**
     * Procesa y publica las noticias pendientes
     * 
     * @param int $limit Cantidad de noticias a procesar por ejecución
     * @return array Resumen de resultados
     */
    public function process_and_publish_news($limit = 1) {
        $articles = $this->scraper->get_unprocessed_articles($limit);
        $results = array(
            'processed' => 0,
            'success'   => 0,
            'errors'    => array()
        );

        if (empty($articles)) {
            return $results;
        }

        $processed_urls = get_option('anai_processed_urls', array());
        $post_status = get_option('anai_post_status', 'draft');
        $default_category = get_option('anai_default_category', 1);
        $selected_cat_ids = get_option('anai_selected_categories', array());

        // Obtener nombres textuales de las categorías de WP permitidas por el usuario
        $allowed_cat_names = array();
        if (!empty($selected_cat_ids) && is_array($selected_cat_ids)) {
            foreach ($selected_cat_ids as $cid) {
                $term = get_term($cid, 'category');
                if ($term && !is_wp_error($term)) {
                    $allowed_cat_names[] = $term->name;
                }
            }
        }

        foreach ($articles as $article) {
            $results['processed']++;

            // 1. Reescribir noticia con IA (pasándole las categorías permitidas del periódico)
            $ai_result = $this->rewriter->rewrite_article($article['original_title'], $article['original_content'], $allowed_cat_names);

            if (is_wp_error($ai_result)) {
                $results['errors'][] = 'Error al reescribir noticia ("' . $article['original_title'] . '"): ' . $ai_result->get_error_message();
                continue;
            }

            // Determinar Categoría: Buscar si existe o crearla dinámicamente
            $post_categories = array($default_category);
            if (!empty($ai_result['category'])) {
                $cat_name = sanitize_text_field(ucfirst(trim($ai_result['category'])));
                $existing_cat = get_term_by('name', $cat_name, 'category');

                if ($existing_cat) {
                    $post_categories = array($existing_cat->term_id);
                } else {
                    // Crear la nueva categoría si no existe en WordPress
                    $new_cat_id = wp_create_category($cat_name);
                    if ($new_cat_id && !is_wp_error($new_cat_id)) {
                        $post_categories = array($new_cat_id);
                    }
                }
            }

            // 2. Crear Post en WordPress
            $post_data = array(
                'post_title'    => sanitize_text_field($ai_result['title']),
                'post_content'  => wp_kses_post($ai_result['content']),
                'post_excerpt'  => sanitize_text_field($ai_result['summary'] ?? ''),
                'post_status'   => $post_status,
                'post_type'     => 'post',
                'post_category' => $post_categories
            );

            $post_id = wp_insert_post($post_data);

            if (is_wp_error($post_id) || !$post_id) {
                $results['errors'][] = 'Error al insertar post en la base de datos de WordPress.';
                continue;
            }

            // 3. Obtener e Insertar Foto Real Periodística (Extraída del artículo original o fototeca HD Unsplash)
            $attachment_id = $this->image_generator->generate_and_attach_image(
                $article['url'],
                $article['original_content'],
                $ai_result['title']
            );

            $content_html = wp_kses_post($ai_result['content']);

            if (!is_wp_error($attachment_id) && $attachment_id) {
                // Asignar como Featured Image
                set_post_thumbnail($post_id, $attachment_id);

                // Insertar también la foto dentro del cuerpo del artículo
                $image_src = wp_get_attachment_image_url($attachment_id, 'large');
                if ($image_src) {
                    $img_tag = '<p><img src="' . esc_url($image_src) . '" alt="' . esc_attr($ai_result['title']) . '" style="width:100%; height:auto; border-radius:8px; margin-bottom:20px;"></p>';
                    $content_html = $img_tag . $content_html;

                    // Actualizar el cuerpo del post con la imagen embebida
                    wp_update_post(array(
                        'ID'           => $post_id,
                        'post_content' => $content_html
                    ));
                }
            } else if (is_wp_error($attachment_id)) {
                $results['errors'][] = 'Aviso Imagen: ' . $attachment_id->get_error_message();
            }

            // 4. Marcar URL como procesada para evitar duplicados en el futuro
            $processed_urls[] = $article['url_hash'];
            update_option('anai_processed_urls', $processed_urls);

            $results['success']++;
        }

        return $results;
    }
}
