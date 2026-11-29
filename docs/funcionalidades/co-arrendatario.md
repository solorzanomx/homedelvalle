# Co-arrendatario (contrato a nombre de dos personas)

> 2026-10-03. Léelo antes de tocar `CoTenantService`, el paso "Tu co-arrendatario" de `TenantRoadmap`, `?para=co_tenant` del Portal, o cualquier lugar que hoy distinga `para=obligado`.

## Regla de negocio (decidida por Alejandro)

Caso real: una inquilina y su pareja quieren rentar juntos, y el contrato debe quedar a nombre de **ambos**. Esto
**NO es un obligado solidario** (ver [[obligado-solidario]]): el obligado es un respaldo que no renta, solo responde
si el inquilino no paga; el co-arrendatario sí es parte directa del contrato, paga y pasa la **misma investigación
completa** (buró, solvencia, referencias) que el titular.

- **Mismo cuestionario completo del titular**: datos personales, identificación y domicilio, trabajo/ingresos **con
  su propio comprobante de ingresos**, antiguo arrendador, 3 referencias personales, y sus documentos (INE o
  pasaporte, comprobante de domicilio, ingresos de los últimos 3 meses). Se omite "información del hogar" (es la
  misma vivienda que el titular) y **garantía propia** (la del trato es una sola, ya capturada por el titular).
- **Siempre opcional y manual** — a diferencia del obligado, ninguna ruta de garantía lo exige. Lo agrega el asesor
  (por teléfono, desde el CRM) o el propio inquilino desde su Portal, solo cuando de verdad van a rentar entre
  varios. No hay "exentar" porque nunca es un requisito automático.
- **Lo llena el INQUILINO TITULAR desde su propio Portal** (mismo patrón que el obligado). El co-arrendatario NO
  tiene cuenta ni Portal: es un `Client` sin `user_id` cuyos datos y documentos captura el titular (`?para=co_tenant`).

## Por qué se generalizó en vez de reusar `obligado_client_id`

El mecanismo de captura (segundo `Client`, sin Portal propio, capturado por el titular desde el suyo) es casi
idéntico al del obligado solidario, así que gran parte del código se **generalizó** en vez de duplicarse:
`PortalExpedienteController`/`PortalDocumentController` ahora manejan un `$secondaryRole` (`null` | `'obligado'` |
`'co_tenant'`) en vez de un bool `$obligadoMode`; `TenantDocumentRows::build()` y `RentalExpedienteStatus::missing()`
ya eran genéricos (reciben cualquier `$clientId` secundario) y no necesitaron cambios.

Lo que **sí** se mantuvo como servicio y columna separados (`CoTenantService`, `co_tenant_client_id`) es el **rol
legal**: mezclar "obligado" y "co-arrendatario" bajo un mismo campo habría etiquetado mal el expediente (alguien que
realmente renta apareciendo como simple respaldo) y el cuestionario de ingresos es distinto (el obligado no cuenta
su comprobante de ingresos aquí — `INCOME_OBLIGADO`; el co-arrendatario sí, usa `INCOME_TENANT` completo, igual que
el titular).

## Mapa de archivos
| Qué | Dónde |
|---|---|
| Alta, estado, avance y **autorización** | `app/Services/CoTenantService.php` (`register`, `status`, `dataProgress`, `tenantMayActFor`, `isPresent`) |
| Columna | `rental_processes.co_tenant_client_id` — migración `2026_10_03_100000` |
| Relación | `RentalProcess::coTenant()` |
| Paso del inquilino (solo aparece si ya existe), 2 botones + corrección de contacto | `TenantRoadmap::coTenant()/nextForCoTenant()` (incluido en `build()` solo si `co_tenant_client_id` está presente), `portal/_tenant_roadmap.blade.php` (bloque `$step['key'] === 'co_tenant'`), `PortalRentalController::storeCoTenant` (`portal.rentals.co-tenant.store`) |
| Cuestionario a nombre del co-arrendatario | `PortalExpedienteController` (`?para=co_tenant`, `subject()`, `show()` computa `$secondaryRole`/`$secondaryRental`), `portal/expediente.blade.php` (`$secondaryRole`, `$secondaryLabel`, banner genérico) |
| Documentos a nombre del co-arrendatario | `PortalDocumentController::index/authorizedDocument` (`?para=co_tenant`), `portal/documents/tenant.blade.php` (`$secondaryRole`), `Livewire/Portal/DocumentUploader::getClient()` (prueba `ObligadoSolidarioService` y `CoTenantService`) |
| Campos que cuentan | `app/Support/ExpedienteFields::INCOME_TENANT` (el co-arrendatario usa el set completo, no `INCOME_OBLIGADO`) |
| Documentos por persona (reusado tal cual, sin cambios) | `TenantDocumentRows::build($rental,$client,$open,true)`; `RentalExpedienteStatus::missing($rental,$clientId)` / `isFullyComplete()` (ahora también exige al co-arrendatario si está presente) |
| CRM: tarjeta (registrar/cambiar, ficha, documentos) | `rentals/_co_tenant.blade.php` (incluida en `rentals/show.blade.php`, tab Investigación), `RentalProcessController::registerCoTenant` |
| CRM: captura rápida al **crear** el trato (checkbox + nombre/celular) | `rentals/create.blade.php` (checkbox `has_co_tenant` junto a Arrendatario), `RentalProcessController::store()` (llama a `CoTenantService::register(..., 'advisor')` tras crear el `RentalProcess`) |
| CRM: comisión de medio mes (quick-pick) | `rentals/create.blade.php` — `setCommission(0.5)` junto al botón de 1 mes (no es parte del co-arrendatario, pedido en la misma sesión) |
| Referencias y arrendador anterior del co-arrendatario | `RentalProcessController::saveReference/savePreviousLandlord/rejectReference/rentalReference` — `who` ahora acepta `tenant|obligado|co_tenant` |
| **Contrato de Arrendamiento (generado)**: nombre del co-arrendatario en el documento | `ContractService::buildVariables()` — `{{inquilino_nombre}}` combina titular+co-arrendatario ("Fulano y Zutano") cuando existe; `{{coarrendatario_nombre}}`/`{{coarrendatario_telefono}}` nuevos, solo del co-arrendatario |

## INVARIANTES — no romper
- **Toda acción "a nombre del co-arrendatario" pasa por `CoTenantService::tenantMayActFor($cliente, $coTenantId)`**:
  solo el inquilino titular de la renta activa cuyo `co_tenant_client_id` coincide. Es la única puerta. Cualquier
  endpoint nuevo `para=co_tenant` debe usarla (mismo patrón que el obligado).
- **El co-arrendatario NO tiene cuenta**: jamás `ClientPortalService::createPortalAccount`. Su correo es opcional y
  se descarta si ya existe (`clients.email` es único) — mismas reglas que el obligado.
- **Es siempre opcional y manual**: no existe (ni debe agregarse) una condición que lo exija automáticamente como
  pasa con el obligado y la ruta de póliza. Si algún día se necesita "requerirlo", es una decisión nueva, no asumir
  que el patrón del obligado aplica igual.
- El co-arrendatario usa `ExpedienteFields::INCOME_TENANT` (completo, con `income_proof_type`), **no**
  `INCOME_OBLIGADO` — si se confunden, su comprobante de ingresos deja de contar para su avance.
- El paso del camino (`TenantRoadmap`) **solo aparece una vez que ya existe** `co_tenant_client_id` — a diferencia
  del obligado, no hay un estado "pendiente de registrar" en el camino (se agrega desde el CRM o desde el botón de
  corrección una vez creado). Si se quiere un alta 100% self-service desde el Portal antes de que exista, hace falta
  diseñar ese punto de entrada (hoy no existe).
- **`isFullyComplete()`** ahora exige también al co-arrendatario si `co_tenant_client_id` está presente, además del
  obligado si es requerido.
- Verificado en consola (transacción con rollback, sin tests formales todavía): alta, edición por el titular,
  cambio de persona por el asesor (no mezcla datos de la anterior), `tenantMayActFor` niega al propietario y a un
  co-arrendatario ya reemplazado, `TenantRoadmap::build()` incluye el paso en el orden correcto, `isFullyComplete()`
  refleja el estado real. Pendiente: tests formales en `tests/Feature/` (mirror de `ObligadoSolidarioTest.php`).

## Pendiente / ideas
1. Tests formales (`tests/Feature/CoTenantTest.php`), mirror de `ObligadoSolidarioTest.php`.
2. Alta 100% self-service desde el Portal (hoy el paso del camino solo aparece una vez creado desde el CRM — ya sea
   al crear el trato en `rentals/create` o después desde `rentals/show` — o desde el formulario de corrección; no
   hay un "+ Agregar co-arrendatario" visible en el Portal antes de que exista).
3. Si en el futuro se necesita un tercer co-arrendatario (3+ personas en el contrato), este diseño (una sola
   columna `co_tenant_client_id`) no escala — habría que pasar a una tabla pivote.

## Hallazgo 2026-11-02 (Renta #11, Alejandro Villalobos + Fernanda Ponce de León) — Contrato de Arrendamiento

Al querer generar el Contrato de Arrendamiento de esta renta se descubrieron dos cosas:

1. **No hay ninguna `ContractTemplate` tipo `rental` activa en producción todavía** — `/admin/contract-templates`
   solo tiene plantillas de Compraventa y de Presentación Inicial. El botón "⚡ Generar contrato automáticamente" de
   `rentals/show.blade.php` fallaría con "No hay una plantilla de contrato de arrendamiento activa". Pendiente:
   Alejandro va a compartir el contrato real que ya usan para crear esa plantilla.
2. **El motor de variables no sabía que podía haber co-arrendatario** (corregido en esta misma sesión):
   - `ContractService::buildVariables()` — `{{inquilino_nombre}}` ahora combina titular + co-arrendatario.
   - `ContractClauseVariableResolver::resolveForRental()` — bug aparte encontrado: `ensureCaratulaClause()` y
     `generateVersion()` (el camino de **cláusulas estructuradas**, mismo sistema que usa Compraventa, activable por
     plantilla vía `ContractTemplate.uses_clauses`) leen `{{comprador_nombre}}`/`{{vendedor_nombre}}` sin importar si
     es venta o renta. Para renta esos tokens **nunca existían** (`resolveForRental()` solo devolvía los tokens de
     `buildVariables()`, que usan nombres distintos: `{{propietario_nombre}}`/`{{inquilino_nombre}}`) — la carátula
     de cualquier Contrato de Arrendamiento generado con cláusulas estructuradas habría salido con el nombre del
     arrendatario en blanco. Se agregaron como alias dentro de `resolveForRental()`, junto con `{{precio_texto}}`
     (que tampoco existía para renta).
   - Verificado con datos desechables (transacción con rollback): con y sin co-arrendatario, `{{inquilino_nombre}}`,
     `{{comprador_nombre}}` (alias) y `{{precio_texto}}` salen correctos. Suite completa sin regresiones.
3. **El "camino legacy" de contratos (`ContractService::generatePdf()`) no tenía identidad de marca.** Hasta este
   hallazgo, un contrato generado desde una plantilla de texto libre (`uses_clauses = false` — el camino que usa
   "⚡ Generar contrato automáticamente" cuando la plantilla NO usa cláusulas estructuradas) se renderizaba con
   Dompdf y un wrapper HTML genérico (sans-serif cualquiera, sin header/footer, sin navy/acento) — el único
   documento del sistema sin la identidad de Home del Valle. Se unificó con el mecanismo que ya existía para el
   camino de cláusulas estructuradas (`generateVersion()`): ahora también usa Browsershot + `headerHtml()`/
   `footerHtml()` de la misma clase (navy `#1e1b4b` / acento `#2563eb`, mismo que `_brand_data.php`). De paso se
   corrigió que `footerHtml()` siempre decía "Rúbrica Vendedor/Comprador(a)" aunque el contrato fuera de renta —
   ahora es dinámico (`Arrendador/Arrendatario(a)` vs `Vendedor/Comprador(a)` según `contract->type`). Ya no se usa
   Dompdf en este archivo (import removido). Verificado con un Contract desechable (rollback): PDF de 89KB con
   header/footer de marca, acentos correctos, folio y rúbricas dinámicas.

## Corregir un registro equivocado (2026-11-29, caso real: se registró como co-arrendatario a quien era el obligado solidario)
En la tarjeta del co-arrendatario (pestaña Investigación):
- **"Quitar co-arrendatario"** (`rentals.co-tenant.remove`): solo desvincula (`co_tenant_client_id = null`). La ficha de la persona y sus documentos se conservan. El contrato y los pagarés quedan solo a nombre del titular.
- **"Es el obligado solidario (moverlo)"** (`rentals.co-tenant.to-obligado`): solo si el trato aún no tiene obligado (o es la misma ficha). La persona pasa a `obligado_client_id` con sus datos y documentos.

Ambas dejan una nota "Cambio en el trato" en el timeline: `RentalStageLog` con `from_stage = to_stage`, que el timeline muestra como nota y no como cambio de etapa.
**INVARIANTE:** nunca borrar la ficha (`Client`) al quitarlo.

## Perfil propio y correo (2026-11-29, caso real: la misma persona quedó en dos fichas y una sin correo)
- **Perfil "tercero"**: `Client::FUENTES_TERCERO` (`lead_source` `obligado_solidario` / `co_tenant`) + `esTercero()` (sin intereses propios).
  - En la ficha: banner "no es un prospecto" con el trato del que forma parte, y se oculta "Captar en renta".
  - "Qué es" sale del rol en el trato (`ClienteResumen::tratosDe` ya incluye `obligado_client_id` → "Obligado solidario").
  - En la lista de clientes **no aparece en "Todos"** (salvo al buscar por nombre); tiene su píldora "Obligados y co-arrendatarios" (`?tipo=tercero`).
- **Correo**: `clients.email` es único. Antes, si el correo ya existía, se descartaba sin avisar y se creaba una ficha duplicada. Ahora `register()`:
  - si es el correo del inquilino o del propietario: lo omite y avisa;
  - si registra el **asesor**: reutiliza la ficha existente (misma persona, sin cambiar sus datos);
  - si registra el **inquilino desde el Portal**: solo reutiliza una ficha de obligado o co-arrendatario de ESTE trato; cualquier otra la omite y avisa. Nunca se expone la ficha de otra persona.
  - El aviso viaja en `$service->aviso` hasta el mensaje del CRM y del Portal.
