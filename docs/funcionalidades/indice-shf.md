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

## Dónde se muestra (2026-12-30, decisión de Alejandro)
Siempre con `IndiceShfDatos::paraClientes()`: **Benito Juárez a 5 años junto al último año, la CDMX como referencia y
NUNCA el nacional** (subió más rápido y haría ver a BJ «estancada»).
- Reporte trimestral (`ReporteMercadoService::datos()['shf']`, bloque «Tendencia del valor · fuente oficial»).
- `/precios` (recuadro «¿Cuánto ha subido el valor en Benito Juárez?», liga a gob.mx) y la metodología (punto 7).

## Ventas propias llevadas a hoy (valuación)
`PrecioMercado::PROPIOS_ANIOS = 3` (antes 2) y `PROPIOS_ACTUALIZAR_MESES = 6`: una venta cerrada propia de más de
6 meses entra con su $/m² × `IndiceShfDatos::factor()` (BJ; si no, CDMX) — `PrecioMercado::actualizacionShf()`.
En el anexo de homologación la fila lleva `*` y la nota dice el % aplicado; en la ficha CRM, «SHF +x%».
Los anuncios NO se ajustan (ya son de los últimos 90 días). `MercadoEstadistica` (mediana de zona) sigue con 2 años sin ajuste.

- **Opinión de Valor** (aprobada por Alejandro con PDF de muestra, 2026-12-30): `OpinionValorReporte::datos()['plusvalia']`
  (solo con `input_colonia_id`, o sea inmueble en BJ) → tarjeta «Plusvalía de la zona · fuente oficial» en «Tu inmueble en
  su mercado» (la sección sale aunque no haya comparables); ventas propias actualizadas dicen «llevada a hoy: +x% (SHF)».
