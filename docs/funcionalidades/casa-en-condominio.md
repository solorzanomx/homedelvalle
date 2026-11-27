# Casa en condominio (tipo propio en propiedades y valuaciones)

> 2026-11-27. Lee esto antes de agregar un tipo de inmueble, tocar `Property::PROPERTY_TYPES`,
> `property_valuations.input_type` o los factores por tipo de `ValuationEngine`.

## Qué resuelve
Las casas en régimen de condominio (varias casas en un lote, con indiviso y cuota de mantenimiento) se
capturaban como "Casa" o "Departamento": la valuación ignoraba la cuota, el terreno salía del lote completo
y anuncios/portales decían "Casa".

## Qué se construyó
- **Propiedades:** `CondoHouse` => "Casa en condominio" en `Property::PROPERTY_TYPES` y el accessor de etiqueta;
  tarjeta de tipo en crear/editar; etiquetas en índice, ficha, ficha PDF, sitio público; búsqueda pública
  "Casa" incluye casas en condominio (+ opción propia). EasyBroker: "Casa en condominio" (está en su catálogo).
  Contratos: habitacional. Captaciones: mapeos de tipo.
- **Valuación:** `input_type = condo_house` (la columna era ENUM → string, migración `2026_11_27_180000_…`).
  - Se compara con el mercado de **casas** (`resolveSnapshot` mapea condo_house → house).
  - `factorMaintenanceFee` aplica a departamentos **y** casas en condominio.
  - El campo de cuota se muestra para ambos.
  - Comparables de venta cerrada (`market_comparables`, ENUM) se guardan como `house`.
- **SEDUVI/catastro:** una unidad de condominio cuyo interior dice "CASA" ("1452 CASA UNO") se trata como casa
  en condominio: m² totales = **su indiviso de terreno** (no la construcción, no el lote completo). En la tarjeta
  SEDUVI de la propiedad hay campo de interior; si la propiedad era "Casa" se cambia a "Casa en condominio" y lo avisa.

## INVARIANTES — no romper
- Nunca buscar snapshots con `property_type = condo_house`: no existen; siempre house.
- En condominio el terreno de la unidad es el indiviso (`unidad.terreno`), nunca `ficha.terreno` (lote completo).
- Si agregas un tipo nuevo: `PROPERTY_TYPES`, accessor, mapas de vistas (`grep -rl "'House'" resources/views`),
  EasyBroker, ValuationController (match + validación `in:`), ENUMs de valuación.

## Cómo probarlo
`php artisan test --filter=CasaEnCondominioTest`.
