# Opinión de Valor: ligar a cliente/inmueble y entregar (2026-12-15)

## Qué resuelve
Una Opinión de Valor creada «suelta» (sin elegir inmueble) no se podía ligar a su cliente ni enviar. Caso real: Francisco Tongo
pidió su opinión de valor, se creó el cliente y la valuación, y no había botón para ligarlas ni mandarla. Además el PDF **nunca
se guardaba**: el documento que aparecía en la ficha del cliente apuntaba a un archivo inexistente.

## Cómo funciona
- Ficha de la valuación → tarjeta **«👤 ¿De quién es?»** (borde ámbar): 1) eliges al cliente (los más nuevos arriba),
  2) uno de sus inmuebles **o «Crear el inmueble con los datos de esta valuación»** (borrador `inactive`, tipo, dirección,
  colonia, m², recámaras, baños, cajones, precio sugerido; responsable = el del cliente o quien liga). Capturar una vez.
- Ligada → **«📤 Entregar al cliente»**: ✉️ correo con el PDF adjunto (correo editable; si el cliente no tenía, se guarda) o
  💬 WhatsApp con mensaje listo y **liga firmada de 60 días** al PDF (wa.me no adjunta archivos).
- Al enviar: la valuación pasa a **Entregada** (`delivered_at`), la ve en su Portal (CaminoVendedor acepta final/delivered),
  queda «📄 Le enviaste…» en el historial; cuando abre la liga, «👀 Abrió su Opinión de Valor» (una vez al día).
- «Generar PDF» ahora guarda el archivo (disco privado) y el documento con su tamaño real.

## Mapa de archivos
- `app/Support/EntregaOpinionValor.php` — ligar, crear inmueble, guardar PDF + documento, liga firmada, mensaje, registros.
- `app/Http/Controllers/Admin/ValuationEntregaController.php` — ligar, correo, whatsapp, descargar (pública firmada).
- `app/Support/OpinionValorPdf.php` — arma el PDF (portada + cuerpo).
- `resources/views/admin/valuations/show.blade.php` — tarjeta `#entrega` arriba de Acciones.
- Rutas: `admin.valuations.ligar|correo|whatsapp`, `opinion-valor.descargar` (`/opinion-de-valor/{id}`, throttle 30/min).

## INVARIANTES
- El cliente se liga **a través del inmueble** (`valuations.property_id` → `properties.client_id`); nunca un client_id suelto.
- Nunca se le quita un inmueble a otro dueño (error claro).
- El correo sale por `EmailService` dentro de `ModoPrueba::manual()` (uno a uno): con envíos manuales apagados, no sale.
- La liga pública exige firma (`hasValidRelativeSignature`) y sirve el archivo con `SecureFiles` (nunca disco público).
- `interactions.user_id` es NOT NULL: la apertura se registra a nombre del asesor del inmueble / quien hizo la valuación.
- El artículo que acompaña la entrega solo se ofrece si está **publicado** y marcado material de apoyo
  (`EntregaOpinionValor::articulo()`); su liga es la personal firmada de `MaterialApoyo::url` (registra «Abrió el artículo…»).

## Cómo probar
Valuación sin inmueble → elegir cliente → «Crear el inmueble» → Ligar → Enviar por WhatsApp → abrir la liga en incógnito
(abre el PDF) → ficha del cliente: documento + historial. Prueba: `OpinionValorEntregaTest`.

## Pendientes
- Selector de cliente es una lista (500 más nuevos); si crece mucho, cambiar a buscador.
- Publicar el artículo `por-que-tu-opinion-de-valor-sale-mas-baja-que-los-anuncios` (borrador, falta imágenes): hasta
  entonces la casilla 📖 no aparece.

## Artículo para sensibilizar el precio (2026-12-16)
Alejandro: los dueños «traen precios en la cabeza muy altos contra la valuación»; quiere entregar siempre la opinión de valor
con una lectura del blog. Partió de un borrador externo «¿Cuánto vale realmente mi casa?»; salieron dos borradores
(migración `2026_12_16_120000_seed_posts_cuanto_vale_realmente`, nunca pisa un slug):
- **Corto, material de apoyo** (`database/seeders/blog-posts/material/por-que-tu-opinion-de-valor-sale-mas-baja-que-los-anuncios.html`,
  ~700 palabras): anuncio ≠ venta, por qué nos cuesta (anclaje con agentes expertos, dotación, lo invertido), Zillow, 5 preguntas,
  tres precios de salida. Es el que viaja con la entrega.
- **Largo, SEO «cuánto vale mi casa»** (`database/seeders/blog-posts/cuanto-vale-realmente-mi-casa-precio-mercado.html`), con referencias.
- Correcciones al original: sin nombres de portales; el método real (−6% oferta → cierre, `PrecioMercado::NEGOCIACION`) en vez
  de «ventas cerradas» que el PDF no muestra; citas verificadas (Kiel y Zabel 5.1% / 8.4%; Zillow 1/5/12%; Bucchianeri y Minson
  dicho como es: salir alto suma unos 117–163 USD); ejemplo en índices (100/115), no en pesos; prompts sin rostros.
- **Entrega:** casilla «📖 Incluir el artículo» (marcada) en la tarjeta `#entrega`. WhatsApp: párrafo + liga personal; correo:
  recuadro aparte con la liga. Se registra «📎 Le mandaste … por WhatsApp/correo» (`MaterialApoyo::registrarEnvio($canal)`).
  Encuadre: «le pasa a todos los dueños», nunca «estás equivocado».

## Presentación Inicial: mismo valor y mismo diseño (2026-12-15)
- **Valores:** `PresentationGeneratorService::valorVenta()` — en venta, la Opinión de Valor del inmueble (`valuacionDe`: la de
  la captación → la más reciente del inmueble, finalizada/entregada primero, sin archivadas): precio de salida y su folio.
  Sin valuación: `EstimadorValor::estimar` (comparables homologados) como «Estimado preliminar». Antes: m² × rango p25–p75 de
  toda la zona → salía muy distinto a la valuación. Renta sin cambio. El editor prellena con lo mismo (`formatEstimatedPrice`);
  si el asesor cambia la cifra, la etiqueta deja de citar la valuación.
- **Diseño:** capa «Alineado a la Opinión de Valor» al final del `<style>` de `pdf/presentations/_layout` (azul marino
  #0d1d35 + azul rey, trazo de la casa en portada, rótulos azul rey, tarjetas redondeadas, precio en tarjeta azul marino).
  Mismo contenido y hojas. Los índigos de `venta_residencial`, `venta_comercial` y `renta_comercial` pasaron a la paleta.

## Precio autorizado en el PDF + repetidos del mismo portal (2026-12-17, OV-00033)
Caso real: el broker proponía publicar en $6,200,000 (filtro «hasta $6,500,000» de los compradores + escrituración, depa sobre
dos avenidas) y el PDF seguía recomendando el precio del sistema ($6,600,000) aunque existía «Ajuste de precio y autorización».
- `_pdf_datos.php`: `$sug = final_price` (el autorizado manda: portada, barra de rango, recomendación). Con precio autorizado,
  «Nuestra recomendación» = «Publicar en $X. » + la justificación del asesor (`price_override_notes`) en vez del texto de la IA,
  y se quitan los «factores clave» que citaban el precio del sistema.
- `OpinionValorReporte::datos`: con precio autorizado, la opción de salida más cercana se publica en ese precio y es la
  «Recomendada» (antes siempre «Precio de mercado»).
- `PrecioMercado::sinRepetidos`: también une el mismo depa publicado dos veces en el MISMO portal (mismos m² ±1.5, recámaras,
  precio ±1.5 %, misma colonia y misma antigüedad); antes solo entre portales distintos y pesaba doble.
- Prueba: `OpinionValorPrecioAutorizadoTest`.
