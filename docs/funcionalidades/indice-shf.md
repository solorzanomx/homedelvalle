# Índice SHF de Precios de la Vivienda (2026-12-30)

## Qué resuelve
Una fuente **oficial, pública y legal** para el Observatorio, después de descartar extraer portales cuyos términos lo
prohíben (Pincali/EasyBroker, sección 9 de sus Términos). La SHF publica cada trimestre un índice calculado con
**avalúos de créditos** (precio de cierre, no de oferta) para el país, la CDMX, la zona metropolitana y algunas
alcaldías, entre ellas **Benito Juárez** (desde 2005). No es precio por m² de colonia: es tendencia de valor.

## Mapa de archivos
- `database/migrations/2026_12_30_090000_create_indice_shf.php` → tabla `indice_shf` (clave «g:/e:/m:», año, trimestre, índice; único por clave+periodo).
- `App\Services\Market\IndiceShfImportador`: `urlUltimo()` (busca el XLSX más nuevo en https://www.gob.mx/shf/documentos/90727),
  `descargar()`, `importar()` (valida las 7 columnas; upsert: la SHF revisa trimestres anteriores).
- `php artisan market:indice-shf [--archivo=]` — programado `twiceMonthly(5, 20, 07:30)` en `routes/console.php`.
- `App\Support\IndiceShfDatos`: `ultimo`, `en`, `variacion` (1 = trimestral, 4 = anual, 20 = 5 años), `factor($desde, $hasta)`
  (lleva un precio viejo a hoy), `serie`, `tabla`, `periodoTexto`; `AMBITOS` y `TIPOS`.
- `/admin/market/indice-shf` (`MarketIndiceShfController`, vista `admin/market/indice-shf`), liga desde el Cierre del mes.

## INVARIANTES
- **Benito Juárez = `m:Ciudad de México|Benito Juárez`**: existe otro en Quintana Roo; nunca buscar solo por municipio.
- Es la única fuente de precios que **sí se nombra** al público («fuente: SHF»). Los portales siguen sin nombrarse.
- No sustituye la Opinión de Valor ni da precio por m²; tipos (depto/casa/nueva/usada) solo son nacionales.
- Importar es idempotente; si la SHF cambia columnas, se detiene con error (no guarda basura).

## Cómo probarlo
`php artisan market:indice-shf` (baja de gob.mx) · `tests/Feature/IndiceShfTest.php`.

## Pendientes (propuestos, sin hacer)
- Mostrarlo en la Opinión de Valor, el reporte trimestral y el sitio público («plusvalía de Benito Juárez según la SHF»).
- Usar `factor()` para actualizar comparables viejos (ventas propias de años anteriores) en la valuación.
