# Publicar en redes v2: Facebook + Instagram (2026-12-08)

Auditoría de Alejandro: «analiza Posts Facebook y dime qué mejorar para poder postear desde aquí». Se usaba poco (4 posts, 1 publicado) porque tenía estos problemas:
- Un programado sin API o sin imagen se marcaba **«Publicado» sin publicar**, y un error se reintentaba cada minuto para siempre.
- El texto **no llevaba liga** al artículo.
- Claude solo recibía el **título** del artículo, aunque la pantalla decía que leía el cuerpo.
- Formato horizontal 1200×628 con tarjeta solo de texto.
- Hashtags inventados («InmueblesDF», «BieneRaices»).
- No publicaba en Instagram.
- No se podía programar desde la pantalla.
- El token y el App Secret estaban en texto plano y además impresos en el HTML de Integraciones.

## Qué hace ahora
- **Fuente blog:** el título se toma del artículo y `generateContent` arma el contenido con título, resumen y hasta 7,000 caracteres del cuerpo.
- **Copy** (`GenerateFacebookPostAction`): reglas de la marca (tú, opinión de valor, cero cifras inventadas, sin portales, 5%, ISR/ISAI sin montos). Hashtags solo de `FacebookPost::HASHTAGS`, filtrados en el servidor.
- **Imagen:** `formato` 4x5 (1080×1350, default) o 16x9 (los posts viejos). Las plantillas reciben `$W`, `$H` y `$vertical`; Split se acomoda en vertical. **📷 Usar foto del artículo** (`fotoArticulo`) pone la portada del blog de fondo. El default es la plantilla Foto.
- **Liga:** `FacebookPost::enlace($canal)` lleva UTM (`utm_source=facebook|instagram`, `utm_medium=social`, `utm_campaign=redes-{id}`). `captionPara()` la agrega en Facebook; en Instagram dice «liga en nuestro perfil».
- **Publicar:** `App\Support\RedesPublicador`, una sola regla para «Publicar ahora» y para lo programado.
  - `impedimento()` revisa la conexión, la imagen y la cuenta de Instagram.
  - Publica por canal y recuerda dónde ya salió (`fb_page_post_id`, `ig_media_id`): un reintento no duplica.
  - Si algo falla, el post queda `failed` con `publish_error` y suma `publish_attempts`.
  - Lo programado reintenta cada 10 min hasta `MAX_INTENTOS` (3) y después avisa a los admins. Sin conexión o sin imagen falla de una vez.
- **Instagram** (`PublishToInstagramAction`): `/{ig}/media` con `image_url` (copia JPG pública) → `/{ig}/media_publish`, que reintenta mientras el contenedor no esté listo → permalink. La cuenta se detecta con `instagram_business_account` de la página (`site_settings.fb_ig_user_id`).
- **Programar:** `POST /programar` (fecha futura, canales, revisa `impedimento` antes). **Quitar:** `POST /desprogramar`.
- **Token:** `site_settings.fb_page_access_token` y `fb_app_secret` con cast `encrypted`. Están en `$hidden`, así que no entran a la caché de `SiteSetting::current()`.
  - Integraciones ya no imprime el valor; un campo vacío conserva el guardado.
  - `social:revisar-token` corre a diario a las 07:30. Guarda `fb_token_revisado_at` y `fb_token_error`, avisa una vez y refresca la cuenta de Instagram. Si falla, la lista muestra un aviso.
- Versión de Graph: `config('services.meta.graph_version', 'v21.0')`.

## INVARIANTES
- Nunca `status = published` si no salió en todos los canales elegidos.
- Un reintento nunca vuelve a publicar en un canal donde ya salió.
- El token nunca se imprime en una vista ni entra a `toArray()`.
- Los hashtags solo salen de `FacebookPost::HASHTAGS`.

Test: `tests/Feature/RedesPublicarTest.php`.

## Requisitos para Instagram (los hace Alejandro)
- La cuenta de Instagram debe ser profesional y estar ligada a la página.
- La app de Meta necesita `instagram_content_publish` (además de `pages_manage_posts`, `pages_read_engagement` e `instagram_basic`).
- En Integraciones, «Probar conexión» dice si encontró la cuenta.

## Fases 3 y 4 (2026-12-08)
- **Del blog a las redes** (`social:preparar-desde-blog`, cada 30 min, 2 por corrida, `services.meta.auto_desde_blog`):
  - Cada artículo programado o publicado (de hace 2 días a 10 días adelante) sin post de redes recibe uno listo: foto del artículo, texto de Claude e imagen generada.
  - Queda en **Por aprobar** (`status = review`), sugerido el día siguiente al artículo (`siguienteHorario`: 13:00 o 19:00, nunca dos posts en el mismo horario).
  - «✓ Aprobar» (`aprobar`) lo programa en su fecha. Si algo falla, queda en borrador con `publish_error` y no se reintenta solo.
- **Desde la ficha de la propiedad:** botón «📱 Publicar en redes» (`desdePropiedad`, `source_type = property`). Toma de fondo la primera foto y arma un carrusel con la galería.
  - El título sale de `RedesFotos::textoPropiedad`: «Departamento en venta en Del Valle» y «2 rec. · 110 m² · $4,450,000».
  - Claude escribe para quien busca, con los datos reales y la estrategia, y nunca pone la dirección.
  - La liga va a la ficha pública con UTM.
  - Reservado, vendido o rentado llevan **letrero** (`#d97706` / `#dc2626`, se inyecta en `RenderFacebookPostAction`).
- **Carrusel** (`extra_images`, hasta 10 con la portada; `RedesFotos::llenarCarrusel` con las fotos del cuerpo del artículo o de la galería):
  - Facebook: todas las fotos van en un solo post (`attached_media` con varias).
  - Instagram: un contenedor por foto (`is_carousel_item`) y luego `media_type = CAROUSEL`.
- **Métricas** (`social:metricas`, diario a las 08:15, lo publicado en los últimos 30 días; `metricas` y `metricas_at`):
  - Facebook: reacciones, comentarios y compartidos; alcance y clics si hay permiso `read_insights`.
  - Instagram: me gusta, comentarios, alcance, guardados y compartidos.
  - **Leads**: `form_submissions.utm_campaign = redes-{id}`.
  - Se muestran en la lista (columna Resultados) y en el post publicado. Lo que Meta no entregue se omite.
- Tests: `RedesPublicarTest` (carrusel, horarios, preparar desde blog, métricas).
