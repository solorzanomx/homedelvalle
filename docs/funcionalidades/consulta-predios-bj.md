# Consulta de predios BJ — ficha por dirección (SEDUVI + catastro)

> 2026-11-26. Lee esto antes de tocar `PredioLookupService`, `CatastroBjController` o `catastro-bj/index.blade.php`.

## Qué resuelve
Antes eran dos pestañas: "Zonificación" y "Catastro". Confundían porque son bases distintas, y no se podía buscar por número. Ahora:
1. **Buscar por dirección** (calle + número + colonia opcional) → **una ficha por predio** con:
   - **SEDUVI**: uso, niveles, área libre y densidad. Potencial calculado: desplante, construcción máxima y viviendas máximas.
   - **Catastro 2021**: todas las cuentas del predio (deptos/locales), con m² de construcción, indiviso, año y valor de suelo catastral. Incluye la mediana por depto y un filtro por interior.
2. **Buscar terrenos para desarrollar**: la lista anterior de zonificación (colonia/calle/niveles/terreno mínimo + CSV), con un enlace "Ficha" en cada fila.

## Las dos bases (por qué son distintas)
| Tabla | Unidad | Llave | Fuente |
|---|---|---|---|
| `zonificacion_predios` | 1 fila por **terreno** | calle + `no_externo` (limpios) | SEDUVI `benito_juarez.csv` (2023) |
| `catastro_predios` | 1 fila por **cuenta predial** (cada depto) | `fid` = polígono del predio; `calle_numero` = texto libre | `catastro2021_BENITO_JUAREZ.csv` |

No hay llave común: catastro no trae la cuenta catastral. Se ligan por dirección y colonia.

## Valuaciones con SEDUVI + catastro (2026-11-27)
Pedido de Alejandro: **toda valuación incluye todo lo que se encuentre en SEDUVI y catastro.**
- **Opinión de Valor** (`PropertyValuation`):
  - Al crear o editar, `ValuationController::consultarSeduvi()` llama a `PredioLookupService::paraValuacion()` y guarda un snapshot en `property_valuations.seduvi_data` (JSON).
  - La consulta usa el bloque "Datos oficiales del predio" del form (`seduvi_calle/numero/interior/colonia`). Si está vacío, lee la dirección libre `input_address` con `parsearDireccion()`.
  - La pantalla de detalle muestra `_seduvi.blade.php`. El PDF agrega una **página 4** solo si `encontrado`.
- **Valor Rápido** y **Valuación Constructor** (Livewire): trait `App\Livewire\Concerns\BuscaPredio` + parcial `livewire/admin/_predio-lookup.blade.php`. Leen `?dir_calle=&dir_numero=&dir_interior=` al montar.
- La ficha de predio (`catastro-bj`) tiene los botones Opinión de Valor / Valor Rápido / Valuación Constructor, y "Valuar →" por depto.
- Valuaciones viejas: `php artisan valuations:backfill-seduvi --dry-run` y luego sin `--dry-run`.
- Perfiles de desarrollo autollenados con los presets erróneos: `php artisan development-profiles:fix-cos --dry-run`. Solo toca los que conservan exactamente el COS/CUS del preset viejo.

## Mapa de archivos
| Qué | Dónde |
|---|---|
| Búsqueda + armado de ficha + potencial | `app/Services/PredioLookupService.php` |
| Controlador (ficha + lista) | `app/Http/Controllers/CatastroBjController.php` |
| Vista | `resources/views/catastro-bj/index.blade.php` |
| Índice en `catastro_predios.fid` | `database/migrations/2026_11_26_120000_add_fid_index_to_catastro_predios.php` |
| Manual del Broker | `database/seeders/help-articles/consulta-predios-bj.md` + migración `2026_11_26_120100_*` |
| Test | `tests/Feature/PredioLookupServiceTest.php` |
| Snapshot en valuación | `ValuationController::consultarSeduvi()`, `create()` (prellenado), columna `seduvi_data` (migración `2026_11_27_100000_*`) |
| Detalle / PDF de la valuación | `admin/valuations/_seduvi.blade.php`, `admin/valuations/pdf.blade.php` (página 4) |
| Form de la valuación (bloque + JS) | `admin/valuations/form.blade.php` (`buscarSeduvi`, `usarSeduvi`), ruta JSON `catastro-bj.lookup` |
| Calculadoras | `app/Livewire/Concerns/BuscaPredio.php`, `livewire/admin/_predio-lookup.blade.php`, `QuickQuote`, `ConstructorValuation` |
| Backfill | `app/Console/Commands/BackfillValuationSeduvi.php` |
| Importador (sin cambios) | `app/Console/Commands/ImportSeduviData.php` |

## INVARIANTES
- **No buscar por `catastro_predios.calle`/`numero`**: el importador toma el ÚLTIMO número de la dirección ("Bayoneta 6 Depto 202" → número 202). Siempre se busca sobre `calle_numero`, y el número exterior es el **primer número después de la última palabra de la calle** (`separarNumero`).
- Las cuentas de un edificio se cargan **por `fid`**, no por texto. Así salen aunque cada una venga escrita distinto. Tiene tope de `MAX_UNIDADES` (600).
- Construcción máxima = terreno × (1 − área libre) × niveles, con terreno **de SEDUVI primero**. En condominio, la suma de indivisos de catastro no es el terreno real.
- **La consulta SEDUVI nunca impide guardar una valuación** (`consultarSeduvi` atrapa errores). Es un dato extra.
- **El snapshot NO guarda la lista de unidades** (pueden ser cientos): solo la ficha resumida + la unidad valuada.
- **PDF de Opinión de Valor: sin `seduvi_data.encontrado` = 3 páginas exactas.** Con datos = 4. Verificar con `pdfinfo` si se toca.
- **Clave SEDUVI = USO NIVELES/ÁREA LIBRE[/DENSIDAD]** (ej. "H 4/20/M"). El número tras la diagonal es SIEMPRE el % de área libre: COS = 1 − área libre, CUS = COS × niveles. Corregido el 2026-11-27 en `ConstructorValuationService::parseSedeviCode()` y `ZONIFICACIONES`; antes se leía como "lote mínimo" y el COS se inventaba (0.60). Test: `tests/Feature/SeduviCodeParserTest.php`.
- Las llaves viejas de `ZONIFICACIONES` (HM6_30, etc.) **no se borran**: pueden estar en `property_development_profiles.zonificacion_key`. Van marcadas `legacy` y no salen en los atajos.
- La vista siempre aclara que el potencial es estimado y el valor catastral es fiscal, no comercial.

## Cómo probarlo
Local: `php artisan app:import-seduvi-data --zonificacion=~/Desktop/benito_juarez.csv --catastro=~/Desktop/catastro2021_BENITO_JUAREZ.csv --truncate`, luego `/catastro-bj?dir_calle=Eugenia&dir_numero=729`. Debe salir H 4/20, 331 m² de terreno, 17 cuentas y la tabla de deptos.

## Pendientes
- Corregir el importador para que guarde `numero` e `interior` bien (hoy no afecta: la búsqueda no los usa).
- Shapefile de SIGCDMX (polígonos) para dibujar el predio en un mapa.
