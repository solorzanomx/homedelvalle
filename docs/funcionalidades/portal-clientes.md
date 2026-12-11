# Portal del Cliente: vendedor, comprador y propietario que renta — 2026-12-03

El inquilino ya tenía "Mi camino" con menú corto y barra inferior (`portal-inquilino-navegacion.md`). Los otros tres
tipos de cliente se quedaron atrás; esto los iguala.

## Vendedor (`App\Support\CaminoVendedor`)
- **Orden que gana la exclusiva:** 1) su Opinión de Valor, 2) precio de salida, 3) documentos **en paralelo desde el
  inicio** (solo hacen falta para firmar), 4) firma del Acuerdo. Antes la valuación esperaba a que le aprobaran
  INE/CURP/comprobante.
- Cada paso se calcula con su dato real (valuación ligada y **finalizada**, `precio_acordado`/`etapa3_completed_at`,
  `isEtapa1Complete`, firma). Antes salía de `portal_etapa`, que sube al ligar la valuación, y marcaba
  "Documentación: Completada" sin documentos aprobados. **`portal_etapa`, `recalculateStage` y el kanban no cambian.**
- La Opinión de Valor solo se ve con `status` final/entregada (`PortalValuacionController`).
- "Tu siguiente paso" arriba (inicio y Mi camino), menú corto (Mi camino, Mi Opinión de Valor, Mis documentos, En el
  mercado al firmar) y barra inferior en celular (`portal/_bottom_nav`). Mi Inmueble aparece al firmar; el
  expediente cuando ya tiene precio; "Mis Documentos" genérico ya no se le muestra (sus documentos van en Mi camino).
- Expediente: nombre precargado del que ya tenemos; ejemplos con "Ej." (parecían datos capturados).

## Mi Inmueble (vendedor y propietario)
- Antes de publicar: lista de preparación (fotos ≥ `PropiedadResumen::FOTOS_MINIMAS`, descripción, precio, publicado).
  Ya no muestra ceros ni "190 días en proceso".
- Publicado: vistas del anuncio (30 días), **su precio por m² contra el rango del Observatorio de su colonia**
  (`PropiedadLista::mercado`), "Ver mi anuncio", días **publicado** (`available_since`) y las métricas de visitas.

## Comprador (`App\Support\PortalComprador`, vista `portal/comprador`)
- Antes, sin oferta en curso: "Tu asesor está configurando tu expediente" y nada más.
- Ahora: inmuebles que le cuadran (**misma regla que Enviar a interesados**, `InteresadosService::inmueblesPara`,
  máx. 12, "Nuevo" si tiene < 14 días), sus visitas (confirmar, cambiar fecha, opinar — rutas públicas `visit.*`),
  su búsqueda editable (`portal.busqueda.guardar`: rango, tipo, colonias) y avisos de opciones nuevas por correo y
  WhatsApp (`ContactConsent::registrar` optin/optout, fuente `portal`). Su proceso de compra cuando hay oferta.
- Ligas a fichas públicas en el dominio del sitio (`config('app.url')` + ruta relativa), nunca en el del Portal.

## Propietario que renta (`App\Support\PasoArrendador`)
- Inicio con su siguiente paso según la etapa del trato y la decisión pendiente sobre el candidato, tarjeta por renta
  con avance, y su asesor. Barra inferior (Inicio, Mi renta, Mi inmueble, Asesor).
- Detalle de su renta: datos bien escritos (antes "san borja 908 · del valle · mexico"), colonia del catálogo, CDMX,
  garantía `deposito` = **"Por definir"** (es el default de la columna), tarjeta del inmueble que no se aprieta en celular.

## General
- `App\Support\AsesorPortal`: el asesor real (quien lleva la captación/renta, su responsable o el WhatsApp de la
  empresa). Antes el menú leía `advisor_whatsapp`, que no existe: "Contactar asesor" nunca aparecía.
- Resumen semanal del Portal: `Schedule::call` (antes `Schedule::job` a la cola de base de datos).
- Inicio con título "Inicio" (salía "Mi Portal" dos veces), nombre con mayúscula, sin "CDMX · CDMX".

## INVARIANTES
- El estado de cada paso del vendedor sale de `CaminoVendedor`, nunca de `portal_etapa` en las vistas del Portal.
- Al cliente nunca se le muestra una valuación en borrador.
- Recomendaciones al comprador = `InteresadosService::inmueblesPara` (una sola regla para CRM, envíos y Portal).
- Ligas a páginas públicas desde el Portal: dominio del sitio.

## Probarlo
Copia de la BD con clientes de prueba de cada tipo; capturas en 390 px (ver la sesión del 2026-12-03).

## Pendientes
- Que el asesor pueda ver el Portal tal cual desde la ficha del cliente para cada tipo (ya existe vista previa).

## Ligas de activación en la BD (2026-12-07)
Caso real: una clienta abrió su liga y vio "Enlace inválido o expirado". Las ligas vivían en la caché, y el
`php artisan cache:clear` de cada deploy las borraba todas.
- Ahora se guardan en `portal_invitations`: solo el hash del token, vigencia de 7 días, `used_at` y un solo uso. Lo maneja
  `ClientPortalService::generateInvitationToken/getUserByInvitationToken/acceptInvitation`. Las ligas viejas que aún
  sigan en la caché todavía se aceptan.
- `ClientPortalService::yaActivo($user)`: usó una liga o aceptó los documentos legales. El botón 💬 WhatsApp de la
  ficha y la checklist del inquilino mandan **liga de activación** a quien nunca activó, aunque la cuenta ya exista.
  Antes mandaban solo la de inicio de sesión y la persona no tenía contraseña.
- **INVARIANTE:** nada que deba sobrevivir a un deploy se guarda en la caché (el deploy hace `cache:clear`).
- Prueba: `php artisan test --filter=PortalInvitacionTest`.


## Incidente 2026-12-11: el Portal del vendedor se quedaba en «Preparamos tu Opinión de Valor»
Una vendedora ya tenía la Opinión de Valor finalizada, su inmueble publicado y compradores interesados, pero su Portal
seguía en el paso 1. La valuación se hizo y finalizó desde la ficha de la **propiedad** y la venta siguió por la
**operación**; la captación (lo único que leía `CaminoVendedor`) nunca se enteró: `etapa3_valuation_id` vacío, sin
`precio_acordado` ni firma registrada.

Arreglo (`CaminoVendedor`):
- `sincronizar()`: si la captación no tiene una valuación finalizada, liga sola la última `final`/`delivered` de su
  inmueble (`inmueble()`: `property_id` o, si falta, la propiedad del cliente con esa dirección o la única que tenga).
  Nunca liga un borrador ni cambia una ya finalizada. Corre en `valuacionVisible()` (Portal, valuación, menú).
- `enMercado()`: operación de venta activa del inmueble o inmueble reservado/vendido → precio y Acuerdo cuentan como
  hechos («Tu inmueble ya está en el mercado»), precio mostrado = el acordado o el del inmueble.

- Precio: con la venta en marcha y sin `precio_acordado`, se registra el de la operación de venta (`amount`) o el del
  inmueble y queda confirmado (`etapa3_completed_at`), para que «Precio de venta» de Mi Opinión de Valor lo muestre como
  acordado. Nunca pisa un precio ya registrado. La fecha de la valuación sale en español (antes «06 de November»).

INVARIANTE: el camino del vendedor se calcula con los datos reales del inmueble y de su venta, no solo con la captación.
