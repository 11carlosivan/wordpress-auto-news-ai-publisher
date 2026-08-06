<?php
if (!defined('ABSPATH')) {
    exit;
}

$ai_provider = get_option('anai_ai_provider', 'gemini');
$ai_api_key = get_option('anai_ai_api_key', '');
$image_provider = get_option('anai_image_provider', 'pollinations');
$image_api_key = get_option('anai_image_api_key', '');
$sources = get_option('anai_sources', '');
$post_status = get_option('anai_post_status', 'draft');
$cron_frequency = get_option('anai_cron_frequency', 'hourly');
$default_category = get_option('anai_default_category', 1);

// Alertas de respuesta
if (isset($_GET['anai_msg'])) {
    $msg_type = sanitize_text_field($_GET['anai_msg_type'] ?? 'info');
    $msg = sanitize_text_field(urldecode($_GET['anai_msg']));
    $class = ($msg_type === 'success') ? 'notice-success' : 'notice-error';
    echo "<div class='notice {$class} is-dismissible'><p><strong>Auto News AI:</strong> {$msg}</p></div>";
}
?>

<div class="wrap">
    <h1>
        <span class="dashicons dashicons-newspaper" style="font-size:32px; width:32px; height:32px; margin-right:8px; vertical-align:middle;"></span>
        Auto News AI Publisher
        <span style="font-size:13px; color:#666; font-weight:normal;">v<?php echo ANAI_VERSION; ?> por <a href="https://11cimedia.com" target="_blank" style="color:#2271b1; text-decoration:none;">11cimedia.com</a></span>
    </h1>
    <p>Configura las fuentes de noticias, claves de API para la Inteligencia Artificial y opciones de publicación automática.</p>

    <div style="display:flex; gap:20px; flex-wrap:wrap; margin-top:20px;">
        
        <!-- Panel Formulario -->
        <div style="flex:2; min-width:320px; background:#fff; padding:20px; border-radius:8px; border:1px solid #ccc; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
            <form method="post" action="options.php">
                <?php
                settings_fields('anai_settings_group');
                do_settings_sections('anai_settings_group');
                ?>

                <h2 style="border-bottom:2px solid #2271b1; padding-bottom:8px;">1. Fuentes de Noticias (URLs de RSS / Periódicos)</h2>
                <p class="description">Introduce las URLs de los Feeds RSS (uno por línea). <strong>Tip:</strong> Puedes agregar feeds específicos de secciones (ej: <code>https://listindiario.com/rss/deportes.xml</code> o <code>https://cnnespanol.cnn.com/category/deportes/feed/</code>):</p>
                <textarea name="anai_sources" rows="6" class="large-text code"><?php echo esc_textarea($sources); ?></textarea>

                <h2 style="border-bottom:2px solid #2271b1; padding-bottom:8px; margin-top:30px;">2. Filtro y Selección de Categorías Permitidas</h2>
                <p class="description">Selecciona únicamente las categorías de tu periódico en las que deseas publicar noticias. La IA clasificará la noticia obligatoriamente dentro de una de estas categorías seleccionadas:</p>
                <div style="max-height:180px; overflow-y:auto; border:1px solid #ccc; padding:10px; border-radius:4px; background:#fafafa; margin-bottom:15px;">
                    <?php
                    $categories = get_categories(array('hide_empty' => false));
                    $selected_cats = get_option('anai_selected_categories', array());
                    if (!is_array($selected_cats)) {
                        $selected_cats = array();
                    }

                    if (!empty($categories)) {
                        foreach ($categories as $cat) {
                            $checked = in_array($cat->term_id, $selected_cats) ? 'checked' : '';
                            echo '<label style="display:block; margin-bottom:5px;">';
                            echo '<input type="checkbox" name="anai_selected_categories[]" value="' . esc_attr($cat->term_id) . '" ' . $checked . '> ';
                            echo esc_html($cat->name);
                            echo '</label>';
                        }
                    } else {
                        echo '<p>No hay categorías creadas aún en WordPress.</p>';
                    }
                    ?>
                </div>

                <h2 style="border-bottom:2px solid #2271b1; padding-bottom:8px; margin-top:30px;">2. Configuración de IA (Texto / Reescritura)</h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">Proveedor de IA</th>
                        <td>
                            <select name="anai_ai_provider">
                                <option value="gemini" <?php selected($ai_provider, 'gemini'); ?>>Google Gemini (Recomendado - Gratuito/Económico)</option>
                                <option value="openai" <?php selected($ai_provider, 'openai'); ?>>OpenAI (GPT-4o-mini)</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Clave de API (API Key)</th>
                        <td>
                            <input type="password" name="anai_ai_api_key" value="<?php echo esc_attr($ai_api_key); ?>" class="regular-text">
                            <p class="description">Consigue tu API Key gratuita de Gemini en <a href="https://aistudio.google.com/" target="_blank">Google AI Studio</a> o de OpenAI en su panel.</p>
                        </td>
                    </tr>
                </table>

                <h2 style="border-bottom:2px solid #2271b1; padding-bottom:8px; margin-top:30px;">3. Generador de Imágenes con IA</h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">Motor de Imágenes</th>
                        <td>
                            <select name="anai_image_provider">
                                <option value="pollinations" <?php selected($image_provider, 'pollinations'); ?>>Pollinations AI (100% Gratis - Sin API Key)</option>
                                <option value="openai" <?php selected($image_provider, 'openai'); ?>>OpenAI DALL-E 3 (Requiere API Key de OpenAI)</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">API Key de Imagen (Opcional)</th>
                        <td>
                            <input type="password" name="anai_image_api_key" value="<?php echo esc_attr($image_api_key); ?>" class="regular-text">
                        </td>
                    </tr>
                </table>

                <h2 style="border-bottom:2px solid #2271b1; padding-bottom:8px; margin-top:30px;">4. Publicación y Automatización</h2>
                <table class="form-table">
                    <tr>
                        <th scope="row">Estado de la Noticia</th>
                        <td>
                            <select name="anai_post_status">
                                <option value="draft" <?php selected($post_status, 'draft'); ?>>Borrador (Recomendado para revisión rápida AdSense)</option>
                                <option value="publish" <?php selected($post_status, 'publish'); ?>>Publicar Directamente</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Categoría de Respaldo (Fallback)</th>
                        <td>
                            <?php
                            wp_dropdown_categories(array(
                                'name' => 'anai_default_category',
                                'selected' => $default_category,
                                'hide_empty' => 0,
                                'class' => 'regular-text'
                            ));
                            ?>
                            <p class="description">La IA clasificará y creará las categorías automáticamente (Deportes, Tecnología, Economía, etc.). Esta categoría solo se usará si no logra detectarse una.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Frecuencia de Automatización</th>
                        <td>
                            <select name="anai_cron_frequency">
                                <option value="hourly" <?php selected($cron_frequency, 'hourly'); ?>>Cada Hora</option>
                                <option value="twicedaily" <?php selected($cron_frequency, 'twicedaily'); ?>>Dos Veces al Día</option>
                                <option value="daily" <?php selected($cron_frequency, 'daily'); ?>>Una Vez al Día</option>
                            </select>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Noticias por Ejecución</th>
                        <td>
                            <?php $articles_per_run = get_option('anai_articles_per_run', 1); ?>
                            <select name="anai_articles_per_run">
                                <option value="1" <?php selected($articles_per_run, 1); ?>>1 Noticia</option>
                                <option value="2" <?php selected($articles_per_run, 2); ?>>2 Noticias</option>
                                <option value="3" <?php selected($articles_per_run, 3); ?>>3 Noticias</option>
                                <option value="5" <?php selected($articles_per_run, 5); ?>>5 Noticias</option>
                            </select>
                            <p class="description">Cantidad de noticias nuevas que el plugin buscará y redactará en cada ciclo automático.</p>
                        </td>
                    </tr>
                </table>

                <?php submit_button('Guardar Ajustes'); ?>
            </form>
        </div>

        <!-- Panel Ejecución Manual / Info AdSense -->
        <div style="flex:1; min-width:280px;">
            
            <div style="background:#fff; padding:20px; border-radius:8px; border:1px solid #ccc; margin-bottom:20px; box-shadow: 0 1px 3px rgba(0,0,0,0.1);">
                <h3 style="margin-top:0;">🚀 Pruebas y Ejecución Manual</h3>
                <p>Haz clic en el botón para extraer 1 noticia de las fuentes ahora mismo, reescribirla con IA y publicar/guardar el borrador inmediatamente sin esperar al Cron.</p>
                
                <form method="post" action="<?php echo admin_url('admin.php'); ?>">
                    <input type="hidden" name="action" value="anai_manual_run">
                    <?php wp_nonce_field('anai_manual_run_action', 'anai_manual_run_nonce'); ?>
                    <?php submit_button('Ejecutar Ahora Mismo', 'primary', 'submit', false); ?>
                </form>
            </div>

            <div style="background:#e7f3fe; padding:20px; border-radius:8px; border:1px solid #b6d4fe;">
                <h3 style="margin-top:0; color:#084298;">💡 Consejos para Aprobación en Google AdSense</h3>
                <ul style="padding-left:20px; line-height:1.6; color:#084298;">
                    <li>Manten el estado en <strong>Borrador</strong> para dedicar 1 minuto al día a revisar titulares y ortografía antes de hacer clic en publicar.</li>
                    <li>Utiliza la API de <strong>Google Gemini</strong> con el prompt pre-configurado para obtener artículos extensos de más de 400 palabras.</li>
                    <li>Las imágenes generadas son únicas y evitan reclamos por copyright de otros medios.</li>
                </ul>
            </div>

        </div>

    </div>
</div>
