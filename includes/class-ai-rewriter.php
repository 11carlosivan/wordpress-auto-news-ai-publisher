<?php
if (!defined('ABSPATH')) {
    exit;
}

class ANAI_AI_Rewriter {

    private $provider;
    private $api_key;

    public function __construct() {
        $this->provider = get_option('anai_ai_provider', 'gemini');
        $this->api_key = get_option('anai_ai_api_key', '');
    }

    /**
     * Reescribe una noticia utilizando IA para garantizar un artículo periodístico original y apto para AdSense
     *
     * @param string $title Titular original
     * @param string $content Texto original
     * @return array|WP_Error Array con 'title', 'content', 'summary', 'image_prompt' o WP_Error
     */
    public function rewrite_article($title, $content, $allowed_categories = array()) {
        if (empty($this->api_key)) {
            return new WP_Error('missing_api_key', 'Falta configurar la clave de API de IA en la pantalla de ajustes.');
        }

        $prompt = $this->build_prompt($title, $content, $allowed_categories);

        if ($this->provider === 'gemini') {
            return $this->call_gemini_api($prompt);
        } else {
            return $this->call_openai_api($prompt);
        }
    }

    private function build_prompt($title, $content, $allowed_categories = array()) {
        $cat_instruction = "Clasifica la noticia en una sola palabra principal en español (ej: Deportes, Política, Economía, Tecnología, Entretenimiento, Internacional, Sociedad, Ciencia, Cultura, Salud).";

        if (!empty($allowed_categories) && is_array($allowed_categories)) {
            $cats_list = implode(', ', $allowed_categories);
            $cat_instruction = "DEBES elegir OBLIGATORIAMENTE la categoría que mejor encaje únicamente dentro de esta lista de categorías permitidas: [{$cats_list}]. No inventes otra categoría.";
        }

        return "Actúa como un periodista profesional senior y redactor jefe de un prestigioso periódico digital internacional.
Tu objetivo principal es tomar la noticia de origen y redactar un ARTÍCULO PERIODÍSTICO EXTENSO, COMPLETO, PROFUNDO Y 100% INÉDITO en español neutro. La redacción debe ser rica en detalles, fluida y estructurada formalmente (mínimo entre 400 y 700 palabras) para cumplir estrictamente con los estándares de contenido de alto valor de Google AdSense.

NOTICIA DE ORIGEN:
Título original: {$title}
Texto de origen:
{$content}

REQUISITOS OBLIGATORIOS DE REDACCIÓN:
1. PARÁFRASEOPROFUNDO: No copies frases literales ni la estructura original. Vuelve a redactar los hechos con un vocabulario periodístico amplio, analítico e imparcial.
2. EXTENSIÓN Y DETALLE: Desarrolla a fondo el tema. Expande los antecedentes, el contexto de los hechos, los implicados y las repercusiones o implicaciones a futuro. El artículo NUNCA debe ser un resumen corto.
3. ESTRUCTURA HTML RICO: Organiza la nota usando:
   - Una introducción impactante que responda al 'Qué, Quién, Cuándo, Dónde y Por qué' (Pirámide Invertida).
   - Al menos dos o tres subtítulos <h2> descriptivos e informativos.
   - Múltiples párrafos desarrollados (<p>).
   - Listas de puntos <ul> / <li> para destacar datos clave si aplica.
   - Una conclusión o reflexión final.
4. CATEGORÍA: {$cat_instruction}
5. TÍTULO SEO: Un titular completamente nuevo, profesional, sin amarillismo pero muy atractivo para Google Noticias (máximo 80 caracteres).
6. RESUMEN: Una meta-descripción de 2 oraciones para redes sociales y motores de búsqueda.
7. PROMPT DE IMAGEN: Un prompt en inglés detallado para generar una fotografía periodística fotorrealista de alta calidad relacionada con el tema (sin texto).

DEBES RESPONDER EXCLUSIVAMENTE EN FORMATO JSON VÁLIDO CON LA SIGUIENTE ESTRUCTURA (sin bloques de markdown ni comillas extrañas):

{
  \"title\": \"Nuevo Titular Periodístico Impresionante\",
  \"category\": \"NombreDeCategoriaPermitida\",
  \"content\": \"<p>Introducción extensa...</p><h2>Contexto del Suceso</h2><p>Párrafo detallado 1...</p><p>Párrafo detallado 2...</p><h2>Repercusiones e Implicaciones</h2><p>Más análisis...</p>\",
  \"summary\": \"Resumen conciso y profesional del artículo...\",
  \"image_prompt\": \"Editorial news photograph showing...\"
}";
    }

    /**
     * Llamada a la API de Google Gemini (Autodetección exacta con los modelos de la API Key)
     */
    private function call_gemini_api($prompt) {
        $api_key = trim($this->api_key);

        // 1. Obtener la lista real de modelos autorizados en tu cuenta de Google AI Studio
        $list_url = "https://generativelanguage.googleapis.com/v1beta/models?key=" . $api_key;
        $list_response = wp_remote_get($list_url, array('timeout' => 15));

        $valid_models = array();
        if (!is_wp_error($list_response) && wp_remote_retrieve_response_code($list_response) === 200) {
            $list_data = json_decode(wp_remote_retrieve_body($list_response), true);
            if (isset($list_data['models']) && is_array($list_data['models'])) {
                foreach ($list_data['models'] as $m) {
                    if (isset($m['supportedGenerationMethods']) && in_array('generateContent', $m['supportedGenerationMethods'])) {
                        // Nombre exacto tal como lo requiere Google AI Studio (ej: models/gemini-1.5-flash-latest o models/gemini-2.0-flash)
                        $valid_models[] = $m['name'];
                    }
                }
            }
        }

        // Si no pudo obtener la lista, usar el valor por defecto
        if (empty($valid_models)) {
            $valid_models = array('models/gemini-1.5-flash-latest', 'models/gemini-1.5-flash');
        }

        $last_error = null;

        // Probar los modelos aprobados en tu cuenta hasta obtener respuesta
        foreach ($valid_models as $model_path) {
            $endpoint = "https://generativelanguage.googleapis.com/v1beta/{$model_path}:generateContent?key=" . $api_key;

            $body = array(
                'contents' => array(
                    array(
                        'parts' => array(
                            array('text' => $prompt)
                        )
                    )
                ),
                'generationConfig' => array(
                    'temperature' => 0.7
                )
            );

            $response = wp_remote_post($endpoint, array(
                'headers' => array('Content-Type' => 'application/json'),
                'body'    => json_encode($body),
                'timeout' => 35
            ));

            if (is_wp_error($response)) {
                $last_error = $response;
                continue;
            }

            $code = wp_remote_retrieve_response_code($response);
            $res_body = wp_remote_retrieve_body($response);

            if ($code === 200) {
                $data = json_decode($res_body, true);
                if (isset($data['candidates'][0]['content']['parts'][0]['text'])) {
                    $raw_text = trim($data['candidates'][0]['content']['parts'][0]['text']);
                    
                    $clean_json = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $raw_text);
                    $parsed = json_decode($clean_json, true);

                    if ($parsed && isset($parsed['title'], $parsed['content'])) {
                        return $parsed;
                    }
                }
            } else {
                $data = json_decode($res_body, true);
                $err_msg = isset($data['error']['message']) ? $data['error']['message'] : $res_body;
                $last_error = new WP_Error('gemini_api_error', "Modelo {$model_path} ({$code}): " . $err_msg);
            }
        }

        return $last_error ? $last_error : new WP_Error('gemini_failed', 'Error al comunicarse con Google Gemini.');
    }

    /**
     * Llamada a la API de OpenAI (gpt-4o-mini)
     */
    private function call_openai_api($prompt) {
        $endpoint = 'https://api.openai.com/v1/chat/completions';

        $body = array(
            'model' => 'gpt-4o-mini',
            'messages' => array(
                array('role' => 'user', 'content' => $prompt)
            ),
            'response_format' => array('type' => 'json_object'),
            'temperature' => 0.7
        );

        $response = wp_remote_post($endpoint, array(
            'headers' => array(
                'Authorization' => 'Bearer ' . trim($this->api_key),
                'Content-Type'  => 'application/json'
            ),
            'body'    => json_encode($body),
            'timeout' => 45
        ));

        if (is_wp_error($response)) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code($response);
        $res_body = wp_remote_retrieve_body($response);

        if ($code !== 200) {
            return new WP_Error('openai_api_error', 'Error en API de OpenAI (' . $code . '): ' . $res_body);
        }

        $data = json_decode($res_body, true);
        if (isset($data['choices'][0]['message']['content'])) {
            $parsed = json_decode($data['choices'][0]['message']['content'], true);
            if ($parsed && isset($parsed['title'], $parsed['content'])) {
                return $parsed;
            }
        }

        return new WP_Error('openai_parse_error', 'No se pudo interpretar el formato JSON devuelto por OpenAI.');
    }
}
