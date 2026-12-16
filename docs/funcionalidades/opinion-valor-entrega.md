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

## Cómo probar
Valuación sin inmueble → elegir cliente → «Crear el inmueble» → Ligar → Enviar por WhatsApp → abrir la liga en incógnito
(abre el PDF) → ficha del cliente: documento + historial. Prueba: `OpinionValorEntregaTest`.

## Pendientes
- Selector de cliente es una lista (500 más nuevos); si crece mucho, cambiar a buscador.

## Presentación Inicial: mismo valor y mismo diseño (2026-12-15)
- **Valores:** `PresentationGeneratorService::valorVenta()` — en venta, la Opinión de Valor del inmueble (`valuacionDe`: la de
  la captación → la más reciente del inmueble, finalizada/entregada primero, sin archivadas): precio de salida y su folio.
  Sin valuación: `EstimadorValor::estimar` (comparables homologados) como «Estimado preliminar». Antes: m² × rango p25–p75 de
  toda la zona → salía muy distinto a la valuación. Renta sin cambio. El editor prellena con lo mismo (`formatEstimatedPrice`);
  si el asesor cambia la cifra, la etiqueta deja de citar la valuación.
- **Diseño:** capa «Alineado a la Opinión de Valor» al final del `<style>` de `pdf/presentations/_layout` (azul marino
  #0d1d35 + azul rey, trazo de la casa en portada, rótulos azul rey, tarjetas redondeadas, precio en tarjeta azul marino).
  Mismo contenido y hojas. Los índigos de `venta_residencial`, `venta_comercial` y `renta_comercial` pasaron a la paleta.
