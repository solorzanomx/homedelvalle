# SEDUVI y catastro en la propiedad (por dirección o cuenta catastral)

> 2026-11-27. Lee esto antes de tocar `PredioSeduviService`, `PropertySeduviController`, la tarjeta
> "SEDUVI y catastro" de `properties/show.blade.php` o `ValuationController::seduviDePropiedad`.

## Qué resuelve
Para valuar una casa en captación y proponer precio hacen falta terreno, construcción, año y uso de suelo
**oficiales**. Antes eso solo vivía en el Perfil técnico (pensado para constructoras) y solo por calle + número.
Caso real: un predio con número con letra que **no existe en SEDUVI con ese número** (la manzana salta al
número vecino): por dirección no hay forma de encontrarlo. La cuenta catastral de la boleta predial sí lo identifica.

## Qué se construyó
- **Tarjeta "SEDUVI y catastro"** en la ficha de la propiedad (`#seduvi`): resumen (uso, niveles/área libre,
  terreno, construcción de catastro, año, construcción máxima, viviendas, valor catastral del suelo), botón
  a la ficha PDF y **Hacer Opinión de Valor**. Formulario: calle + número **o cuenta catastral**; y subir el
  PDF a mano (`POST properties/{p}/seduvi/pdf`).
- **`PredioSeduviService`**: `aplicar()` (lo usan la tarjeta y el Perfil técnico), `porCuenta()` (base
  importada por `zonificacion_predios.cuenta_catastral`; si no está, **lee la ficha en línea de SEDUVI** con
  `parsearFichaHtml`), `normalizarCuenta()` ("040-272-25-000-3" → "040_272_25"), `ligaPorCuenta()`.
- Guarda en `property_development_profiles.seduvi_data` (mismo formato que `paraValuacion`) + PDF oficial
  (`Document` categoría `ficha_seduvi`) y llena `lot_area` / `construction_area` / `year_built` **solo si estaban vacíos**.
- **Opinión de Valor**: al crearla desde la propiedad usa la ficha guardada (superficies, colonia, dirección);
  al guardar, si la búsqueda por dirección falla, usa la de la propiedad.
- **Por ubicación** (sin número ni boleta): liga de Google Maps (o lat/lng guardadas) → `PredioSeduviService::cercanos()`
  lista los 6 lotes de SEDUVI más cercanos (por centroide, ±130 m) con su cuenta; "Usar este" consulta por cuenta.
  Caso real: el lote estaba en la base de SEDUVI con `no_externo = "0"` → nunca salía por número.
- **Buscador de predios**: "1448 BIS" es otro número exterior, no un interior del 1448 (antes el 1448 salía
  con el catastro del 1448-BIS).

## Mapa de archivos
| Qué | Dónde |
|---|---|
| Consulta + guardado | `app/Services/PredioSeduviService.php` |
| Rutas de la tarjeta | `PropertySeduviController::store/upload`, `routes/web.php` (`properties.seduvi`, `properties.seduvi.upload`) |
| Tarjeta | `resources/views/properties/show.blade.php` (bloque `#seduvi`) |
| Perfil técnico (campo cuenta) | `PropertyDevelopmentProfileController::traerSeduvi`, `properties/development-profile.blade.php` |
| Valuación | `Admin\ValuationController::create`, `consultarSeduvi`, `seduviDePropiedad` |
| BIS | `PredioLookupService::separarNumero` |

## INVARIANTES — no romper
- **Condominio: elegir la unidad** (2026-11-27, caso Vértiz 1248: consultar sin interior llenó 802 m² del predio en vez de 166 del Depto 1). `paraValuacion` guarda `unidades` (lista corta) en `seduvi_data`; la tarjeta las lista con "Es esta" (`modo=unidad` → `PredioSeduviService::elegirUnidad`, sin volver a consultar ni bajar PDF). `datosFisicos()` nunca pisa lo capturado a mano, **pero sí corrige** m² que son iguales a los totales del predio (los puso SEDUVI) cuando ya hay unidad. `porCuenta` también respeta el interior.
- Nunca pisar superficies/año que capturó el broker: solo se llenan vacíos.
- Solo se descarga la ficha de SEDUVI construida por `ligaPorCuenta` (dominio SEDUVI) — `SeduviFichaPdfService::ligaValida`.
- `parsearFichaHtml` quita `<script>` y comentarios ANTES de `strip_tags`: el JS de la página trae
  `hora < 12` y `strip_tags` cortaba ahí todo el texto (bug real al probar en vivo).
- La ficha en línea NO trae catastro (construcción/año): `construccion_total`/`anio` quedan null y las vistas
  muestran "—", nunca "0 m²".
- Hay lotes con `no_externo` "0"/vacío en `zonificacion_predios`: solo se encuentran por ubicación o cuenta.
- `BIS` pegado al número exterior; una letra suelta al final ("1005 A") también (ya existía).

## Cómo probarlo
`php artisan test --filter=SeduviEnPropiedadTest` (cuenta, liga, parseo de la ficha en línea con script, BIS).
Manual: propiedad → tarjeta SEDUVI y catastro → cuenta catastral → Traer → Hacer Opinión de Valor.

## Pendientes
- `porCuenta` asume Benito Juárez (`nombreConexion=cBenitoJuarez`).
- Por cuenta en línea no hay catastro: capturar construcción y año de la escritura/boleta predial.
