# Blog: el generador enlaza las herramientas que captan

> 2026-12-06. Léelo antes de tocar `BlogAIService::INTERNAL_PAGES`.

## Qué resuelve
El generador de artículos con IA (Campañas IA, `/admin/blog-campaigns`) solo podía enlazar las páginas de
`INTERNAL_PAGES`, y ahí no estaban la calculadora **¿Cuánto vale tu inmueble?** (`/cuanto-vale-mi-inmueble`) ni
**Analiza tu predio** (`/analiza-tu-predio`), que son las dos puertas de captación del sitio desde la revisión de
diciembre (`sitio-publico-revision-2026-12.md`). Los artículos para dueños mandaban a páginas genéricas.

## Mapa de archivos
| Qué | Dónde |
|---|---|
| Páginas enlazables (con la descripción que lee la IA) | `app/Services/BlogAIService.php` → `INTERNAL_PAGES` |
| Prueba | `tests/Unit/BlogGeneradorHerramientasTest.php` |

## INVARIANTES
- Toda herramienta pública que capte (calculadora, Analiza tu predio, las que vengan) va en `INTERNAL_PAGES` con una
  descripción que diga **para quién es** (dueño de departamento / de casa o terreno): la IA elige el enlace por ella.
- Las cifras siguen sin escribirse en el artículo (regla "CERO cifras de precios inventadas"): se remite al
  Observatorio o a la calculadora.

## Cómo probarlo
`php artisan test --filter=BlogGeneradorHerramientasTest`.

## Imágenes que fallan (2026-12-06)
Las imágenes de los borradores las genera `GenerateBlogImagesAction` con **GPT Image 2.6 Flare** (OpenAI, `OPENAI_API_KEY`; desde 2026-12-07 — OpenAI apagó GPT Image 1 Mini el 1-dic-2026 y respondía 400 "model does not exist"; el modelo se cambia sin código con `OPENAI_IMAGE_MODEL` en el .env; ~US$0.03 por imagen a calidad medium;
ya no Gemini). El primer borrador de la campaña de diciembre salió sin imágenes: la cuenta de la API **no tenía saldo**
(429 "no credits remaining"). El fallo era mudo: el aviso decía "listo para tu OK" y los `{{IMGn}}` se borraban, así que
al reintentar las imágenes interiores ya no tenían dónde ir.

Ahora:
- `generateAll()`/`execute()` devuelven las imágenes que fallaron con el mensaje de la API.
- Si alguna falló, el borrador **conserva sus `{{IMGn}}`**; al reintentar (Re-generar imágenes → Generar todas →
  Continuar al editor) entran en su lugar.
- `injectIntoBody()` inserta antes del 2.º/4.º/6.º `<h2>` una imagen interior que existe pero ya no tiene marcador ni
  está en el texto (borradores de antes del arreglo), sin duplicarla.
- El aviso de la campaña dice **"⚠ Borrador listo, pero SIN imágenes"** con el motivo en palabras
  (`BlogCampaignProducer::motivoImagenes`: saldo agotado / falta la llave / mensaje de la API).
- Aprobar un borrador limpia cualquier `{{IMGn}}` que quede (nunca sale literal al sitio) y avisa si no tiene portada.

Prueba: `tests/Feature/BlogImagenesSinSaldoTest.php`.

## Enlaces internos en el editor (2026-12-06)
El editor (TinyMCE) de posts y páginas tenía `relative_urls: false` sin `convert_urls: false`: al guardar desde el CRM,
un enlace `/precios` quedaba como `https://admin.homedelvalle.mx/precios` (redirige con 301 al sitio, pero es un salto
extra y no es la URL canónica). Ahora lleva `convert_urls: false` en posts y páginas (los correos y contratos NO: ahí
sí se quieren absolutas). Se revisaron los 44 posts publicados: ninguno tenía enlaces al host del CRM.
**Invariante:** un editor de contenido público nunca convierte URLs al host donde se edita.

## Año editorial (2026-12-06)
El generador no le decía a la IA la fecha y ésta ponía el año por su cuenta ("Guía 2026" en diciembre).
`BlogAIService::anioEditorial()`: **desde noviembre, el año siguiente** (un post de diciembre vive todo el año que
viene). La línea `FECHA:` va en el prompt de temas y en el del redactor, y en las búsquedas de mercado.

## Artículos de departamento cierran con la calculadora (2026-12-06)
`BlogCluster::llevaCalculadora($post)`: slug con "departamento" o "depa" y que NO sea de herencias → el formulario
final del post es `<livewire:forms.valor-inmueble>` (referencia de su colonia gratis → rango con nombre y WhatsApp),
en lugar del `cta-capture` del cluster. El lead sale `vendedor`/`propietario_renta`, `LEAD_CALCULADORA_VALOR`, con
`source_page` = `/blog/{slug}` (`ValorInmueble::$sourcePage`, bloqueado) y su `landing_post_id` por la atribución de sesión.
**Invariante:** igual que el cta-capture, la calculadora final no depende de `$bodyEndsWithCta`
(`BlogLeadOptimizationsTest`). Campos a 16 px en celular (`text-base sm:text-sm`, iOS no hace zoom).

## Artículos de departamento con el patrón de los que más convierten (2026-12-06, reemplaza la sección anterior)
Comparados con los dos posts que traen casi todos los leads (costo de sucesión e ISR de herencia): estos abren con la
situación del lector y una **respuesta concreta arriba** (tabla), y su **herramienta** (calculadora de sucesión) está a
300–670 palabras; el form final es el `cta-capture`. Los primeros posts de departamento abrían con "depende", sin cifra,
el primer formulario real era el genérico a ~860 palabras y la calculadora quedaba al final (~1,500).
Ahora, si `BlogCluster::llevaCalculadora($post)`:
- **Respuesta corta** (`blog/_respuesta-precio-depa`, `App\Support\PrecioDepaBlog`): precio por m² de departamentos en
  venta de su zona (zona sacada del slug, máx. 2), por antigüedad, con nº de anuncios y mes — solo publicados de
  anuncios reales (`oficialesDeZona` + `es_anuncios_reales`); sin dato no sale.
- **La calculadora va en el slot medio** (`#hdv-form`, en lugar del form rápido genérico), con el corte a ~30% del
  artículo (`BlogBodyEnhancer::enhance(..., $corte)`); el atajo del celular dice "Calcula cuánto vale tu depa".
- El **final** vuelve a ser el `cta-capture` del cluster (como los posts de herencias).
- El generador tiene reglas de **arranque** (situación del lector + respuesta en 3 frases; prohibido "depende",
  "Si te preguntas…", presentarse), seguridad sin relleno y ~1,500 palabras máx.
**Invariante:** un solo formulario a media lectura (calculadora XOR sucesión XOR form rápido) — `BlogLeadOptimizationsTest`.

## Cifras de la búsqueda web (2026-12-06)
El prompt del redactor recibía el resultado de la búsqueda web de mercado con "úsalos en el artículo", y un borrador
salió con plusvalías y proyecciones sin fuente ("8.7%", "de 5 a 5.4 millones en 2027"). Ahora ese bloque es **solo
contexto** y la regla de cero cifras incluye porcentajes de plusvalía y proyecciones. **Invariante:** ninguna cifra de
mercado en un post sale de la IA; los precios los pone el sitio (recuadro del Observatorio, calculadora).

## Bloques e imágenes que sube Alejandro (2026-12-07)
- `blog_campaigns.imagenes_auto` (false = no llama a la API de imágenes; el borrador conserva `{{IMGn}}` y sus prompts)
  y `buffer` ∈ 1/3/5/10, editables en la campaña (`BlogCampaignController::ajustes`). `blog:campaign-produce` cada 15 min
  (antes cada hora), uno por corrida. Al llenarse el bloque: aviso `blog_campaign_bloque` "Bloque de N borradores listo".
- `posts.revisado_at` (botón ✓ Marcar revisado): la revisión completa la hace Claude con el skill `revisar-post-blog`.
  La lista muestra *imágenes N/4* y revisado; aprobar avisa si faltan.
- Pantalla Imágenes: **Copiar prompt** (prefijo: 16:9 realista, sin rostros, sin marcas, texto en español) y **Subir
  imagen** → `GenerateBlogImagesAction::subir()`: recorte 1440×810 JPG 82, `storePath` (reemplaza la anterior y su URL en el
  texto), portada o `injectIntoBody(conservarFaltantes)`; `alt_{key}` en `image_prompts` (default: título del post).
Prueba: `BlogImagenesSinSaldoTest::test_subir_imagen_a_mano_la_recorta_y_la_pone_en_su_lugar`.
- (2026-12-07) Post de departamento **sin colonia en el slug** (p. ej. "vender o rentar mi departamento en Benito Juárez"):
  el recuadro muestra **todas las zonas de BJ** con el depa seminuevo (`PrecioDepaBlog::resumenBj`), excluye
  `roma-sur-doctores` (es Cuauhtémoc) y, si el slug habla de rentar (`hablaDeRenta`: renta/rentar/rento), agrega la
  **renta por m² al mes** al lado de la venta. Solo anuncios reales publicados.

## Cadencia diaria y huecos (2026-12-07)
Alejandro decidió publicar **mínimo 1 diario** en diciembre (opción de 2) y después nunca dejar de publicar.
- `BlogCampaign::CADENCIAS`: 21 (3 diarios: 08/13/18 h, 2026-12-08 para sacar todo antes de enero), 14 (2 diarios), 7 (diario), 5, 3, 2, 1 por semana; se cambia en la campaña → **Publicar** (form de ajustes) o al crearla.
- `horasDelDia()`: la hora fija y, con 2 diarios, otra 10 h después (08:00 → 18:00).
- `nextPublishDate()` con diario o más: el **primer día libre desde mañana**, contando cualquier post programado o publicado ese día (de la campaña o no). Antes programaba después del último y los días sueltos quedaban vacíos. Menos que diario: igual que antes (último + intervalo).
- **INVARIANTE**: aprobar nunca amontona más posts en un día que los de la cadencia. Test: `BlogCadenciaDiariaTest`.

## Temas a mano (2026-12-08)
La auditoría de diciembre mostró que los temas que eligió la IA (departamento y zonificación) no traen clics ni leads, y que herencias con intención de dinero o plazo da el 95 % de los clics y todos los leads. Alejandro decidió escoger él los temas.
- Campaña → Mapa de temas → **✍ Agregar temas a mano**: una línea por tema, `Título | búsqueda objetivo | enfoque` (`BlogCampaignController::addTopics`, `BlogCampaign::parseTemasManuales`).
- Entran **al principio** de los pendientes (se producen primero), con `manual = true` (etiqueta "✍ a mano"); no se repiten títulos que ya estén en el mapa.
- El **enfoque** llega al generador en `brief.key_points`, antes de las lecciones editoriales (`BlogCampaignProducer::produceNext`).
- **INVARIANTE**: "Generar más temas" reemplaza los pendientes de la IA pero **conserva los manuales**. Test: `BlogTemasManualesTest`.

## Fecha propuesta y «Aprobar los revisados» (2026-12-08)
Alejandro: «que tú les pongas la fecha y los dejes listos ya solo para aprobar».
- `posts.publicar_el` (migración `2026_12_08_140000`): fecha propuesta de un **borrador**. La pone quien revisa, en el orden pensado (alternando temas), desde la fila del borrador en la campaña: «📅 Sale: …» con un campo de fecha. Vacío = la siguiente libre. Ruta `admin.blog-campaigns.fecha`.
- `published_at` sigue siendo solo de programados y publicados. El editor de posts la limpia en los borradores, por eso la propuesta va en otra columna.
- `nextPublishDate($excluir)` cuenta como ocupados los programados y publicados **y** los borradores con `publicar_el`. Elige la primera hora libre del día (08/13/18 con 3 diarios), no la «n-ésima».
- `fechaAlAprobar()`: la propuesta si sigue en el futuro; si no, la siguiente libre. La usan «Aprobar y programar» y **✓ Aprobar los N revisados** (`aprobarRevisados`, en orden de fecha propuesta). Al aprobar, `publicar_el` vuelve a null.
- **INVARIANTE**: dos propuestas nunca caen en el mismo horario, y una propuesta vencida no programa en el pasado. Test: `BlogCadenciaDiariaTest::test_fecha_propuesta_aparta_el_horario_y_aprobar_la_usa`.
