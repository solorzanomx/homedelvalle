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

## Mapa de archivos
| Qué | Dónde |
|---|---|
| Búsqueda + armado de ficha + potencial | `app/Services/PredioLookupService.php` |
| Controlador (ficha + lista) | `app/Http/Controllers/CatastroBjController.php` |
| Vista | `resources/views/catastro-bj/index.blade.php` |
| Índice en `catastro_predios.fid` | `database/migrations/2026_11_26_120000_add_fid_index_to_catastro_predios.php` |
| Manual del Broker | `database/seeders/help-articles/consulta-predios-bj.md` + migración `2026_11_26_120100_*` |
| Test | `tests/Feature/PredioLookupServiceTest.php` |
| Importador (sin cambios) | `app/Console/Commands/ImportSeduviData.php` |

## INVARIANTES
- **No buscar por `catastro_predios.calle`/`numero`**: el importador toma el ÚLTIMO número de la dirección ("Bayoneta 6 Depto 202" → número 202). Siempre se busca sobre `calle_numero`, y el número exterior es el **primer número después de la última palabra de la calle** (`separarNumero`).
- Las cuentas de un edificio se cargan **por `fid`**, no por texto. Así salen aunque cada una venga escrita distinto. Tiene tope de `MAX_UNIDADES` (600).
- Construcción máxima = terreno × (1 − área libre) × niveles, con terreno **de SEDUVI primero**. En condominio, la suma de indivisos de catastro no es el terreno real.
- La vista siempre aclara que el potencial es estimado y el valor catastral es fiscal, no comercial.

## Cómo probarlo
Local: `php artisan app:import-seduvi-data --zonificacion=~/Desktop/benito_juarez.csv --catastro=~/Desktop/catastro2021_BENITO_JUAREZ.csv --truncate`, luego `/catastro-bj?dir_calle=Eugenia&dir_numero=729`. Debe salir H 4/20, 331 m² de terreno, 17 cuentas y la tabla de deptos.

## Pendientes
- Corregir el importador para que guarde `numero` e `interior` bien (hoy no afecta: la búsqueda no los usa).
- Botón "Usar en valuación" que mande los m² del depto a Valor Rápido / Opinión de Valor.
- Shapefile de SIGCDMX (polígonos) para dibujar el predio en un mapa.
