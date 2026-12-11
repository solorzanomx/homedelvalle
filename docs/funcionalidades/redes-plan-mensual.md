# Redes: plan del mes con aprobación + diseño editorial (2026-12-10)

## Qué resuelve
Alejandro: «que se generen a la semana o al mes para autorizar todo desde antes y desentenderme un mes; estético para
Instagram, orgánico, de buen gusto y que ataque a nuestro público». Antes, el piloto (redes-piloto.md) armaba cada día
los posts de mañana con 2 plantillas (`fb-foto`, `fb-split-dark`), la liga en el texto y un solo caption.

Ahora:
- **📅 Plan del mes** (`/admin/facebook-posts/plan?mes=YYYY-MM`): un post por día (Alejandro eligió 1/día), calendario con
  miniaturas, **✓ Aprobar todo**. NADA del plan sale sin aprobar (`status = review` hasta aprobar).
- **Diseño editorial** con la identidad de la marca: plantilla `facebook/templates/editorial.blade.php`, una lámina por
  render a 1080×1350 (4:5), colores SOLO de `resources/css/app.css` (brand-50/300/500/700/950), Inter (la de los
  documentos), logo azul en claro / blanco en oscuro (`logo_path` / `logo_path_dark`).
- **Texto por red**: `caption` (Instagram: gancho en la 1.ª línea, valor, «guárdalo o mándaselo», 3-5 hashtags) y
  `caption_fb` (conversacional, termina en una pregunta). En Facebook **la liga va en el primer comentario**
  (`FacebookPost::comentarioFacebook`, `fb_comment_id`).

## La semana (`RedesEditorial::SEMANA`)
| Día | Formato (`template`) | Material |
|---|---|---|
| Lun, Jue 19:00 | `ed-carrusel`: portada con foto + 3-5 ideas (alterna lámina de texto y con foto) + cierre | artículo del blog (alterna nuevos / mejores por `BlogDesempeno`) |
| Mar 19:00, Sáb 11:00 | `ed-propiedad`: carrusel de fotos limpio (pie = espacio de la galería) + cierre «agenda tu visita» | propiedad disponible con ≥ 4 fotos, no publicada en 30 días |
| Mié 19:00 | `ed-mito`: mito / realidad (una lámina) | artículo del blog |
| Vie 19:00 | `ed-dato`: precio por m² de departamento de una zona + cierre «¿y el tuyo?» | `MarketZoneSnapshot::oficialesDeZona`, solo `source = portales` publicado |
| Dom 11:00 | «libre»: el que mejor rinde entre carrusel / mito / cerrado (`RedesPiloto::elegir`, explora 20%) | — |
**Fechas importantes** (`FechasRedes`, agregado el mismo 2026-12-10 a pedido de Alejandro): si el día cae en una, sale
`ed-fecha` (source_type `fecha`) en lugar del de la semana. Año Nuevo, Reyes, predial (lunes después de Reyes), San
Valentín, Natalicio de Benito Juárez (21 mar, «nuestra alcaldía lleva su nombre»), lunes de Semana Santa, declaración
anual (15 abr), Día del Niño, Día de las Madres, Día del Padre (3.er domingo de junio), Independencia (15 sep), 19 de
septiembre, Día del Arquitecto (1 oct), Día de Muertos (2 nov), Posadas (16 dic), Nochebuena y Fin de año. Tono `celebra` (cálido, sin
vender), `util` (recordatorio + cierre suave) o `solemne` (19 sep: respeto, nada comercial). Sin liga. Fuera a
propósito: fechas religiosas y las que cambian sin regla (Jornada Notarial, Buen Fin): se agregan a mano.
**Imágenes que hagan falta** (generalizado 2026-12-11): al preparar cada día, `RedesEditorial::faltaImagen` revisa
qué láminas necesitan foto y no la tienen (portada y la 2.ª idea de un carrusel cuyo artículo no trae portada ni fotos
interiores; la lámina de una fecha) y las genera (máx. 2 por post). **Nunca en posts de propiedades** (`admiteImagen`:
solo sus fotos reales). La pantalla de láminas tiene el bloque 🖼 por cada lámina que admite imagen, y el calendario
cuenta las generadas y las que no se pudieron. **Planear la semana** (`planearSemana`: los próximos 7 días).
**Imagen de acuerdo al tema** (`RedesImagen`): Claude escribe la escena (`prompt_imagen`, en inglés, sin rostros ni
texto) y se genera en vertical con el modelo de imágenes del blog (OpenAI) o, si falla, Gemini; la lámina de fecha sale
con la foto a sangre y degradado azul. Si los dos fallan, queda tipográfica con `imagen_error` y en la pantalla de
láminas: corregir la escena + ✨ Generar, Copiar prompt, Subir imagen, Quitar imagen (`imagen-tema`).
Respaldo si no hay material (`RESPALDO`): propiedad → cerrado → carrusel; dato → mito → carrusel; mito ↔ carrusel.
`ed-cerrado` (vendido/rentado de los últimos 60 días): foto con píldora del estado + cierre al dueño de la zona.

## Flujo
1. `planearMes($mes)` crea los días libres como `review` con `slides = null`, `plan_mes`, `piloto = true`, `pilar` del
   formato (`PILAR`). Segundos.
2. `prepararPendientes()` (`social:preparar-plan` cada 5 min, 4 por corrida — no hay worker de colas; el botón prepara
   los 2 primeros): fotos cortadas a 4:5 (`RedesFotos::guardar`), Claude escribe (agente `redes.editorial`, Sonnet 5.5
   bajo) y se renderiza cada lámina (Browsershot). Un error queda en `publish_error` y se reintenta 1 vez.
3. Alejandro revisa/corrige (`/{post}/laminas`: textos por lámina + captions → re-render), **↻ Rehacer**, **Quitar**,
   y **✓ Aprobar todo** (`aprobarMes`: solo los que tienen láminas e imagen y fecha futura).
4. `social:publish-scheduled` publica como siempre (`RedesPublicador`); Facebook pone el comentario con la liga.
5. El día 22 (`recordarSiguienteMes`) avisa (campanita + push) si el mes siguiente no tiene plan.

## Mapa de archivos
- `app/Support/RedesImagen.php` — foto de fondo del tema (OpenAI → Gemini; prefijo «NO HUMAN FACES»).
- `app/Support/FechasRedes.php` — calendario de fechas importantes (fijas, Día del Padre, Semana Santa con Pascua calculada sin la extensión calendar).
- `app/Support/RedesEditorial.php` — plan, candidatos, Claude, armado de láminas, render, aprobar, recordatorio.
- `resources/views/facebook/templates/editorial.blade.php` — tipos de lámina: portada, punto, foto_texto, cierre, mito, dato, foto, estado.
- `app/Console/Commands/PrepararPlanRedes.php` — `social:preparar-plan [--planear=YYYY-MM] [--n=4]`.
- `app/Http/Controllers/Admin/FacebookPostController.php` — `plan`, `planearMes`, `aprobarMes`, `laminas`, `guardarLaminas`, `rehacer`, `quitarDelPlan`.
- `resources/views/admin/facebook-posts/plan.blade.php`, `laminas.blade.php`; botón en `index.blade.php`.
- `app/Models/FacebookPost.php` — `slides`, `caption_fb`, `fb_comment_id`, `plan_mes`; `esEditorial`, `comentarioFacebook`, `captionPara`, `enlace` (market_zone → /precios/{slug}).
- `app/Actions/FacebookPost/PublishToFacebookAction.php` — primer comentario con la liga.
- `app/Support/RedesPiloto.php::planear` — no agrega en días del plan.
- Migraciones `2026_12_10_090000_redes_plan_mensual_editorial` (columnas + agente) y `2026_12_10_091000_seed_help_plan_mensual_redes`.
- Manual: `database/seeders/help-articles/plan-mensual-redes.md`. Test: `tests/Feature/RedesPlanMensualTest.php`.

## INVARIANTES
- **Nunca se genera ni se cambia una foto de una propiedad** (ni a mano: `imagenTema` lo rechaza).
- **Fechas: nunca vender en `celebra`/`solemne`**; el 19 de septiembre sin CTA comercial; sin cifras del predial ni de impuestos.
- **Nada del plan se publica sin aprobar**: nace `review`; solo `aprobarMes` / `aprobar` lo pasan a `scheduled`.
- **Una fecha reemplaza el post automático de su día** (plan o piloto, `review`/`scheduled`), nunca uno hecho a mano ni uno publicado: volver a pulsar «Llenar los días libres» agrega las fechas a un mes ya armado.
- **Un post por día**: no pisa días con un post (que no sea `failed`/`draft`); re-planear no duplica.
- **Las cifras las pone PHP**, nunca la IA: el dato de precios sale de `datoZona` (solo anuncios reales publicados,
  mismo número que /precios); a la IA se le prohíben números en la lámina del dato y se le quitan si los pone.
- **El pie de las fotos de una propiedad = el espacio de la galería** (la IA no ve las fotos: ponía «La cocina» en la calle).
- **Facebook editorial sin liga ni hashtags en el texto**; la liga va en el comentario. Vendido/rentado → calculadora
  (`/cuanto-vale-mi-inmueble`), nunca la ficha del inmueble cerrado.
- **Solo colores de la marca** en la plantilla (sin crema/dorado: Alejandro lo corrigió 2026-12-10). Nunca nombrar portales.
- Una propiedad que dejó de estar disponible no se publica como disponible (`pilar = propiedad`, check de `publicarProgramados`).

## Cómo probarlo
`php artisan test --filter=RedesPlanMensualTest`. Con datos: `php artisan social:preparar-plan --planear=2027-01 --n=1`
y abrir `/admin/facebook-posts/plan?mes=2027-01`.

## Pendientes
- Reels (video vertical con las fotos de la propiedad): el formato que más llega a no seguidores.
- Etiqueta de ubicación (colonia) en Instagram: requiere el `location_id` de la página de Facebook.
- Detrás de cámaras / equipo: necesita fotos reales de Alejandro y Ana Laura.
- Métricas por formato: `RedesPiloto::aprendizaje` ya agrupa por `template`; revisar en ~6 semanas qué formato rinde.
