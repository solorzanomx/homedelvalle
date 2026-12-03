# Propiedades: capturar una vez (alta, edición, lista y ficha) — 2026-12-03

## Qué resuelve
- **Fotos del alta**: se comprimen en el navegador (como en Editar). Antes una foto de celular (>5 MB) rechazaba
  todo el formulario y se perdían las fotos elegidas.
- **Borrador de captación** (`status = 'inactive'`, lo crea `CaptacionIntakeService`): ahora es un estado del
  formulario (`Property::STATUSES`). Antes no existía en el select y al guardar la propiedad pasaba sola a "En captación";
  la lista lo pintaba como "En Captación" y no lo contaba.
- **Datos que la Opinión de Valor necesitaba y se re-capturaban** en cada valuación: piso, elevador, interior,
  m² de terraza/roof/jardín, conservación, exterior/interior, vista, bodega y situación legal. Mismas opciones que
  la valuación; `ValuationController::desdePropiedad()` los prellena (también cuota, medios baños y amenidades).
- **Renta**: `monthly_rent_price`, `allows_pets`, `minimum_lease_months`, `included_services`, `available_from`
  existían en la BD pero ninguna pantalla los capturaba (Enviar a interesados ya leía la renta mensual).
- **Responsable** = usuario del equipo (`assigned_user_id`, `User::asignables()`), como clientes y leads. La tabla vieja
  `brokers` (`broker_id`) ya no se edita; la migración pasó el responsable por correo.
- **Ubicación**: colonia del catálogo (Maps la autollena) y `colony` = su nombre al guardar; ciudad por default
  Ciudad de México; sin ejemplos de Guadalajara.

## Pantallas
- **Alta corta** (3 pasos): 1) Lo básico (tipo, operación, ubicación, precio, responsable, propietario; título opcional,
  se arma "Departamento en venta en Del Valle Centro") con botón **Crear ya, completo después**; 2) El inmueble;
  3) Fotos y anuncio. Los códigos de EasyBroker/Inmuebles24 ya no se piden en el alta (están en Editar).
- **Edición por bloques**: Datos · Inmueble (incluye renta si la operación es renta) · Legal (antes escondido en
  "Media e Integraciones") · Fotos y anuncio (descripción, video, portales) · Estrategia.
- **Lista**: pestaña Borradores, filtro por responsable, búsqueda por propietario; cada tarjeta con m² de construcción
  (antes el total), **días publicada** (desde que pasó a Disponible, `available_since`), **precio contra el Observatorio**
  (su $/m² contra la mitad central publicada de su zona, tipo y antigüedad) y **"Le falta"** (`App\Support\PropiedadLista`).
- **Ficha**: los datos para valuar y las condiciones de renta en Características; tarjeta **Responsable**; "Le falta"
  incluye lo que la valuación necesita (m², año, conservación) y las condiciones de renta.

## Mapa de archivos
- `app/Http/Controllers/PropertyController.php` — `reglas()` (una sola lista para alta y edición), `normalizar()`.
- `app/Models/Property.php` — `STATUSES`, `CONDITIONS`, `UNIT_POSITIONS`, `VIEWS`, `LEGAL_STATUSES`, `SERVICIOS_RENTA`, `assignedUser()`.
- `app/Observers/PropertyObserver.php` — `saving`: `available_since` al pasar a Disponible.
- `resources/views/properties/form/_ubicacion|_inmueble|_renta|_legal.blade.php` — bloques compartidos por alta y edición.
- `app/Support/PropiedadLista.php` — días, mercado y faltantes de cada tarjeta.
- `app/Http/Controllers/Admin/ValuationController.php::desdePropiedad()` — prellenado de la Opinión de Valor.
- Migración `2026_12_03_150000_add_inmueble_fields_to_properties.php`.

## INVARIANTES
- Toda regla de validación de propiedad va en `PropertyController::reglas()`; no volver a duplicarla.
- Un estado nuevo de propiedad se agrega en `Property::STATUSES` (el select y la validación salen de ahí).
- Las opciones de conservación/vista/posición/legal deben ser las MISMAS claves que la Opinión de Valor.
- Las tablas de propiedades en tests con esquema mínimo necesitan `available_since` (el observer la escribe).
- El responsable es `assigned_user_id`; no volver a listar `brokers` en formularios de propiedad.

## Pendientes
- `available_since` de lo que ya estaba disponible se tomó de su última actualización (aproximado).
- Fusionar "Clientes interesados" (deals) y la tarjeta de interesados del costado de la ficha.
