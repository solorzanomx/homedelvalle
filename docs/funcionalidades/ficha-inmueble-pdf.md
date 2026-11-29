# Ficha del inmueble (PDF para compradores e inquilinos)

**Qué resuelve (2026-11-29):** la ficha PDF de la propiedad no seguía la identidad de los demás documentos (logo blanco invisible, colores propios, "MXN$… MXN", letrero "RENTA" + "VENDIDO", títulos en minúsculas, media página vacía, ~4.5 MB). Rehecha sobre `pdf/_brand_data.php`.

## Decisiones de Alejandro
- **Nunca número exterior**: calle y colonia (la dirección exacta se da al agendar).
- **Ubicación aproximada**: `ZonaMapaService` (círculo ~130 m desplazado del punto real, OpenStreetMap, sin llave, con caché). Sin coordenadas → solo la zona en texto.

## Mapa de archivos
- `app/Support/FichaInmuebleData.php`: todos los datos (título "Tipo en Colonia", `calleSinNumero`, `bonito`, `ciudad`, precio con una sola moneda y $/m² en venta, mantenimiento en renta, datos clave, specs, amenidades, fotos comprimidas a JPEG con GD, mapa, QR a la página pública, asesor o versión institucional).
- `resources/views/pdf/ficha-inmueble.blade.php` + `pdf/_ficha-caracteristicas.blade.php`: franja navy con logo claro y pie de la Opinión de Valor.
  - Página 1: foto principal + 2 de apoyo, título/precio, datos clave, descripción (o características si no hay), ubicación aproximada y contacto con QR.
  - Página 2 solo si hay descripción o ≥ 3 fotos más: características, amenidades, galería de 6 y "+N fotos en línea".
- `PropertyFichaController`: `pdf()` (CRM y pública; la pública da 404 si está archivada; `?broker=0` = institucional), `generar()`, `email()` manda un mensaje corto con la ficha **adjunta en PDF** (antes el HTML viejo como cuerpo).
- `config/document_registry.php` → `ficha_inmueble` (documento de marca).
- Se borró `properties/partials/ficha.blade.php`.
- Fix compartido: `FichaPredioData::calleSinNumero` confundía "UNO 45" con "No. 45" (`\b` agregado).

## INVARIANTES
- La plantilla nunca lee `$property->address`: todo pasa por `FichaInmuebleData` (calle sin número).
- Letrero coherente con la operación: cerrada = "Rentada" en renta, "Vendida" en venta; "Reservada" si está apartada.
- Colores/logo/fuente solo de `_brand_data.php`. Si cambias el contenido, agrega una entrada al changelog del registro.

## Probar
`php artisan test --filter=FichaInmueblePdfTest` y abrir `/properties/{id}/pdf`.

## Pendiente
La página pública de la propiedad (`public/propiedad/_location`) todavía muestra la dirección completa y el mapa exacto de Google.
