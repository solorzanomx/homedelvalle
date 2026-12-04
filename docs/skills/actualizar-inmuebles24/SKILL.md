---
name: actualizar-inmuebles24
description: Descarga el reporte semanal de Rendimiento de cada anuncio de Home del Valle en Inmuebles24 y lo sube al CRM. Úsala cuando Alejandro diga "actualiza Inmuebles24", "baja los reportes de Inmuebles24", "actualiza las estadísticas de los portales", o en la tarea programada de los lunes. Requiere Claude in Chrome con las sesiones de Inmuebles24 y del CRM ya abiertas por él. No es para buscar precios de otros anuncios.
---

# Actualizar Inmuebles24 (Home del Valle)

Bajas el Excel de "Rendimiento" de cada anuncio de Home del Valle en Inmuebles24 y lo subes al CRM. Con eso se llenan
"La promoción de tu inmueble" del dueño y su resumen semanal. Inmuebles24 no tiene API: se hace con el navegador.

## Reglas (no negociables)
- **Nunca escribas contraseñas.** Si Inmuebles24 o el CRM piden iniciar sesión, detente y pídele a Alejandro que entre él.
- **Si aparece un captcha o una verificación de "no soy robot", detente** y avísale. No lo resuelvas ni lo rodees.
- **En Inmuebles24 solo lees y descargas.** No edites, pauses, publiques, destaques ni pagues nada. Solo abres las páginas de desempeño de los anuncios de la lista.
- Ve a ritmo de persona: espera unos segundos entre un anuncio y otro.
- No inventes números. Si algo no carga o el formato cambió, repórtalo.

## Pasos

1. **Herramientas.** Carga las de Claude in Chrome en una sola búsqueda (tabs_context_mcp, tabs_create_mcp, navigate, computer, find, read_page, get_page_text, file_upload, tabs_close_mcp). Llama primero a tabs_context_mcp y trabaja en pestañas nuevas.

2. **Qué anuncios faltan.** Abre `https://admin.homedelvalle.mx/properties/inmuebles24`.
   - Si sale el login del CRM, detente y pide que inicie sesión.
   - La tabla `#i24-anuncios` tiene una fila `tr[data-i24-anuncio]` por anuncio, con `data-posting-id`, `data-status`, `data-hasta` (última semana con datos) y `data-pendiente="1"` si está disponible y le falta la semana.
   - Toma los `data-posting-id` con `data-pendiente="1"`. Si Alejandro pidió "todos", toma todos los que estén en estado "Disponible".
   - Si no hay pendientes, dilo y termina.

3. **Por cada anuncio** (uno a la vez):
   1. Abre `https://www.inmuebles24.com/panel/desempeno?postingId=<ID>&show=statistics` (con `&show=statistics` entra directo a "Estadísticas del aviso"). Navega con la URL completa (carga nueva); si se queda cargando (ChunkLoadError), usa una pestaña nueva.
   - Si aparece **"Validación de datos de contacto"**, pulsa **"Omitir por ahora"**: no llenes ni guardes nada.
   2. Si pide iniciar sesión, detente y pídele a Alejandro que entre a Inmuebles24.
   3. Si después de ~20 s sigue en esqueleto o en blanco, ciérrala y ábrela otra vez en pestaña nueva **una sola vez**. Si vuelve a fallar, anota el anuncio como "no cargó" y sigue con el siguiente.
   4. Si no entraste directo, pulsa **"Ver Estadísticas"**. Junto a las pestañas Exposición / Visualizaciones / Interesados está el **ícono de descarga (⬇)**: púlsalo. Sale "¡Exportado con éxito!" y se descarga `Rendimiento_período_<ID>.xlsx` (tarda unos segundos en aparecer en Descargas).
   - **Comprueba que el archivo llegó** antes de seguir. Si dice "Exportado con éxito" pero no aparece, Chrome está bloqueando "varias descargas automáticas" de inmuebles24.com: detente y pídele a Alejandro que lo permita (ícono en la barra de direcciones, o Configuración → Privacidad → Configuración de sitios → Descargas automáticas → Permitir inmuebles24.com). No cambies tú esa configuración.
   5. Cierra la pestaña y espera unos segundos antes del siguiente.
   - Ojo: `/panel/estadisticas` (menú superior) es de toda la cuenta y **no** sirve.

4. **Subir al CRM.** Vuelve a la pestaña `.../properties/inmuebles24`.
   - Sube los archivos descargados (en Descargas; el más reciente de cada `<ID>`) al input `#i24-files` con file_upload, todos juntos, y pulsa **"Subir reportes"**.
   - Si file_upload rechaza la ruta de Descargas, copia los archivos a una carpeta de la sesión (scratchpad o la de salidas) y súbelos desde ahí; si no puedes, dile a Alejandro qué archivos arrastrar.
   - Si arriba sale un aviso rojo (`[data-i24-errores]`), repórtalo tal cual.

5. **Verificar y reportar.** Lee `#i24-resultados`: cada `[data-i24-resultado]` trae `data-ok`.
   - Un "OK" solo cuenta si dice cuántas semanas entraron.
   - Si alguno dice "no trajo semanas reconocibles", Inmuebles24 cambió su formato: avísale a Alejandro para revisar el importador.
   - Termina con un resumen corto, por ejemplo: "Actualicé 5 de 6 anuncios: … · No cargó: Casa Amores (149…), reintenta luego".

## Si algo cambió
Si Inmuebles24 cambió su pantalla (ya no existen "Ver Estadísticas" o el ícono de descarga), no adivines: describe lo que ves y detente.
