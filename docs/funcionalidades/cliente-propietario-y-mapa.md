# Cliente propietario/representante con su inmueble + liga de Google Maps

> 2026-11-27. Lee esto antes de tocar la sección "Su inmueble" de `clients/create`,
> `ClientController::validarInmueblePropio/ligarInmueblePropio`, `GoogleMapsLinkService`
> o el parcial `properties/_maps-link.blade.php`.

## Qué resuelve
1. Al dar de alta un cliente que es **dueño** (o **representante** del dueño) no había forma de ligarlo a
   su inmueble: había que ir después a Propiedades y buscarlo como propietario.
2. El alta mostraba campos de comprador (calificación financiera) aunque el cliente fuera vendedor.
3. La ubicación de la propiedad era texto libre, sin mapa.

## Qué se construyó
- **`properties.owner_relation`** (`propietario` | `representante`, `Property::OWNER_RELATIONS`): qué es del
  inmueble el cliente de `client_id`. Editable en crear/editar propiedad.
- **Alta de cliente → "Su inmueble"** (`type-section` venta,renta_propietario): relación + modo
  `Después` / `Ya está en el CRM` (solo propiedades sin dueño) / `Darlo de alta ahora` (crea la propiedad
  en `captacion`, precio 0 si no se dio, operación según el interés: solo renta_propietario → `rental`).
- **Calificación Financiera** del alta envuelta en `type-section` compra,renta_inquilino.
- **Liga de Google Maps** (`properties.google_maps_url`, `latitude`, `longitude`): campo + botón "Autollenar"
  (`POST properties/maps-lookup` → `PropertyController::mapsLookup`) en crear/editar propiedad y en el alta de
  cliente; mapa embebido (sin llave) en editar y en la ficha (`show`, tarjeta Ubicación).

- **2026-11-28: también al EDITAR cliente** (reporte de Alejandro: editando un cliente existente no aparecía,
  solo se había hecho en el alta). La sección vive en el parcial `clients/_su_inmueble.blade.php` (alta y
  edición); en edición lista los inmuebles del cliente y se ve siempre si ya tiene alguno. `update()` usa
  `validarInmueblePropio` + `ligarInmueblePropio` en la misma transacción que guarda al cliente.

## Mapa de archivos
| Qué | Dónde |
|---|---|
| Leer la liga (expandir corta, coords, dirección, geocodificación inversa) | `app/Services/GoogleMapsLinkService.php` |
| Endpoint + guardado de coords al guardar | `PropertyController::mapsLookup`, `aplicarMapa`, `coloniaCatalogo` |
| Campo reutilizable (prefijo `np_` en alta de cliente) | `resources/views/properties/_maps-link.blade.php` |
| Alta y edición de cliente | parcial `clients/_su_inmueble.blade.php` (incluido en `create` y `edit`), `ClientController::create/store/edit/update/propiedadesSinDueno/validarInmueblePropio/ligarInmueblePropio` |
| Etiqueta "Representante" | `clients/show.blade.php` (pestaña Propiedades) |
| Migración | `2026_11_27_160000_add_maps_and_owner_relation_to_properties.php` |
| Manual | `database/seeders/help-articles/cliente-propietario-y-mapa.md` (+ migración `..._160100_`) |

## INVARIANTES — no romper
- **SSRF:** el servidor solo descarga ligas que pasen `GoogleMapsLinkService::esLigaValida` (maps.app.goo.gl,
  goo.gl/maps, google.com|com.mx|mx con www/maps) y al expandir una liga corta **no sigue** una redirección
  hacia un host que no sea de Google (`withoutRedirecting` + revisión manual de `Location`). Nunca cambiar a
  `Http::get($urlDelUsuario)` con redirecciones automáticas.
- Coordenadas: el **pin** (`!3d…!4d…`) manda sobre `q=`/`ll=` y sobre `@lat,lng` (centro de la vista, puede
  estar a cuadras del inmueble).
- Autollenar **nunca sobrescribe** un campo con datos sin que el broker lo pida ("Reemplazar").
- Alta con "Ya está en el CRM": si la propiedad ya tiene dueño se rechaza (no se le roba a otro cliente).
- La propiedad creada desde el alta nace en **`captacion`** (no pública) y sin foto de Street View
  (Street View puede mostrar el número exterior — ver ficha para constructoras).
- Cliente y propiedad se crean/guardan en una sola transacción (alta y edición).
- **"Su inmueble" va en alta Y edición** (mismo parcial): no volver a ponerlo solo en `create`.
- Borrar la liga en editar propiedad borra las coordenadas.

## Cómo probarlo
`php artisan test --filter=ClientePropietarioYMapaTest` (validación de hosts, redirección fuera de Google,
parseo pin/dirección, alta con inmueble nuevo/existente, renta → rental).
Manual: Clientes → Nuevo → marcar Venta → Su inmueble → Darlo de alta ahora → pegar liga → Autollenar.

## Pendientes
- La geocodificación inversa usa la API de Geocoding de Google si la llave la tiene habilitada; si no, OpenStreetMap.
