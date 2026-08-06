# 📰 Auto News AI Publisher for WordPress

[![WordPress Plugin](https://img.shields.io/badge/WordPress-v5.8%2B-blue.svg)](https://wordpress.org)
[![PHP Version](https://img.shields.io/badge/PHP-v7.4%2B-777bb4.svg)](https://php.net)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)
[![Author](https://img.shields.io/badge/Developed%20by-11cimedia.com-0073aa.svg)](https://11cimedia.com)

**Auto News AI Publisher** es un poderoso plugin de automatización para WordPress diseñado para periódicos digitales, portales de noticias y blogs. Extrae noticias de fuentes RSS, reescribe el contenido utilizando la Inteligencia Artificial de **Google Gemini** u **OpenAI (ChatGPT)** para crear artículos 100% únicos y extensos (optimizados para cumplir con las políticas de **Google AdSense**), y descarga e inserta fotografías periodísticas en alta definición automáticamente.

---

## ✨ Características Principales

- 🔄 **Extracción Multi-Fuente (RSS Reader)**: Monitorea múltiples periódicos o secciones temáticas (Deportes, Economía, Política, Farándula, etc.).
- 🧠 **Reescritura de Noticia con IA**:
  - Utiliza **Google Gemini API** (gratuito/económico) o **OpenAI (GPT-4o-mini)**.
  - Genera titulares impactantes optimizados para SEO.
  - Redacción inédita extensa (400 - 700+ palabras) con estructura periodística formal (introducción, subtítulos `<h2>`, párrafos `<p>`, listas y conclusiones).
- 🏷️ **Filtro y Clasificación de Categorías**:
  - Clasificación temática inteligente basada en el contenido.
  - Asignación estricta a las categorías de tu WordPress seleccionadas vía checkboxes.
  - Creación dinámica de nuevas categorías si no existen.
- 🖼️ **Imágenes Periodísticas Reales (HD)**:
  - Extracción automática de la foto real del hecho noticioso desde la fuente original.
  - Integración con fototeca editorial HD para garantizar imágenes nitidas y con aspecto profesional.
  - Inserción como **Imagen Destacada (Featured Image)** y dentro del cuerpo del artículo.
- ⏰ **Publicación Programada (WP-Cron)**:
  - Frecuencia configurable (Cada hora, 2 veces al día o diario).
  - Define la cantidad de publicaciones por ciclo (1, 2, 3 o 5 noticias).
  - Opción de guardar como **Borrador** (para revisión rápida) o **Publicar Directamente**.
- 💰 **Optimizado para Monetización (Google AdSense)**: Garantiza contenido único de alto valor evitando infracciones por plagio o raspado de bajo valor.

---

## 🛠️ Requisitos del Sistema

- **WordPress**: v5.8 o superior.
- **PHP**: v7.4 o superior.
- **API Key de Google Gemini** (Gratuita en [Google AI Studio](https://aistudio.google.com/)).

---

## 🚀 Instalación Paso a Paso

1. **Descargar el Plugin**:
   - Descarga la última versión en archivo `.zip` desde [https://github.com/11carlosivan/wordpress-auto-news-ai-publisher/releases](https://github.com/11carlosivan/wordpress-auto-news-ai-publisher/releases).
2. **Subir a WordPress**:
   - Ve a tu panel de administración de WordPress: `Plugins > Añadir nuevo > Subir plugin`.
   - Selecciona el archivo `.zip` y haz clic en **Instalar ahora**.
3. **Activar**:
   - Haz clic en **Activar plugin**.

---

## ⚙️ Configuración Inicial

1. En la barra lateral del administrador de WordPress, haz clic en el menú **Auto News AI**.
2. **Fuentes (URLs RSS)**: Ingresa las URLs de los feeds RSS de los periódicos que deseas monitorear (uno por línea).
3. **Categorías Permitidas**: Marca las casillas de las categorías de tu sitio donde deseas que se publiquen las noticias.
4. **Configuración de IA**:
   - Selecciona **Google Gemini**.
   - Pega tu **API Key** obtenida gratuitamente en [Google AI Studio](https://aistudio.google.com/).
5. **Frecuencia y Estado**:
   - Selecciona el estado (*Borrador* o *Publicar Directamente*).
   - Configura la frecuencia de ejecución y la cantidad de noticias por ciclo.
6. Haz clic en **Guardar Ajustes**.

---

## 🧪 Prueba Manual Inmediata

En la barra derecha de la pantalla de ajustes del plugin, encontrarás el botón **"Ejecutar Ahora Mismo"**. Haz clic en él para probar la extracción, reescritura e inserción de tu primera noticia en tiempo real.

---

## ☕ Apoya el Proyecto (Donaciones)

Si este plugin te ha sido de utilidad y deseas apoyar su desarrollo continuo, mantenimiento y nuevas funciones, ¡puedes realizar una donación!

- **PayPal**: [carlosivancastillo11@outlook.com](https://www.paypal.com/cgi-bin/webscr?cmd=_donations&business=carlosivancastillo11@outlook.com&currency_code=USD&item_name=Donacion+Plugin+WordPress+Auto+News+AI)

[![PayPal](https://img.shields.io/badge/Donate-PayPal-00457C.svg?logo=paypal&logoColor=white)](https://www.paypal.com/cgi-bin/webscr?cmd=_donations&business=carlosivancastillo11@outlook.com&currency_code=USD&item_name=Donacion+Plugin+WordPress+Auto+News+AI)

---

## 📄 Licencia

Este proyecto se distribuye bajo la licencia **MIT**. Desarrollado y mantenido por [11cimedia.com](https://11cimedia.com).
