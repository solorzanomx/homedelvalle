# Trato de renta: nace cuando el inquilino quiere apartar

**Decisión de Alejandro (2026-11-29):** "llega el lead y cuando quiere formalizar o apartar el inmueble, ahí empieza el trato". Antes había dos sistemas paralelos sin un camino claro: la operación "En renta" (`Operation` type=renta) solo creaba el `RentalProcess` al **cerrar**, y el trato también se creaba a mano ("Nueva renta") **siempre en etapa Captación** y sin ligarse a la operación — al cerrar la operación se creaba un **segundo** RentalProcess duplicado.

## El camino único
1. **Rentar → 1. Captar**: el propietario firma la exclusiva.
2. **Rentar → 2. En renta** (`Operation` renta): publicar y buscar inquilino. Los leads de inquilino llegan a **Leads**.
3. El inquilino **quiere formalizar o apartar** → **iniciar trato**, desde:
   - la ficha del lead inquilino: **"✍️ Quiere apartar: iniciar trato"** (convierte a cliente si hace falta y abre el formulario con él como inquilino), o
   - la operación en renta: tarjeta **"¿Ya hay inquilino? → Iniciar trato con inquilino"**.
4. **Rentar → 4. Trámite con inquilino** (`RentalProcess`): nace en **Investigación** (`TratoRentaService::ETAPA_CON_INQUILINO`), se liga a la operación (`operation_id`), el inquilino queda como `secondary_client_id` de la operación y ésta avanza a Investigación. Aquí viven apartado, investigación, póliza, contrato, entrega y el Portal del inquilino.
5. Al **cerrar** la operación, `spawnRentalProcess()` reutiliza ese trato (`tratoExistente()`); solo si no hay trato crea uno en "activo" (comportamiento anterior).
6. **Rentar → 5. Rentadas**: pagos, renovaciones y salidas.

## Los leads de renta esperan a calificarse (2026-11-29)
`CreateOperationFromLead` (al llegar un lead arrendatario/propietario_renta creaba Client + Operation al instante, y con un lead sin correo lo colgaba al primer cliente sin correo) **ya no está registrado**. Ahora, como cualquier lead:
- **Arrendatario** → al convertir, `LeadConversionService::asegurarBusquedaInquilino()` crea su búsqueda en Rentar → 3. Inquilinos (etapa Contacto), sin duplicar.
- **Propietario de renta** → al convertir va al alta de captación con `tipo=renta` (ficha y lista de leads).

## Mapa de archivos
| Archivo | Qué hace |
|---|---|
| `app/Services/TratoRentaService.php` | `operacionDe`, `vincular`, `tratoExistente`, `ETAPA_CON_INQUILINO` |
| `RentalProcessController::store` | etapa inicial (Investigación si hay inquilino) + `vincular` |
| `OperationChecklistService::spawnRentalProcess` | reutiliza el trato existente (y su póliza) |
| `Admin\FormSubmissionController::convertToClient` | `iniciar_trato=1` → `rentals.create?tenant=…` |
| `operations/show.blade.php`, `admin/form-submissions/show.blade.php` | botones para iniciar el trato |
| `tests/Feature/TratoRentaTest.php` | cableado |

## INVARIANTES
- **Un trato por renta.** Toda creación de RentalProcess con inmueble que tiene una operación "En renta" activa sin trato debe pasar por `TratoRentaService::vincular`.
- Trato **con inquilino** nace en Investigación; **sin inquilino** (alta manual de propietario) sigue en Captación.
- `spawnRentalProcess` busca trato existente antes de crear.
- El avance de la operación usa `changeStage` (deja log y dispara automatizaciones de etapa; con modo prueba no sale correo).

## Ficha del cliente: "Captar en renta" (2026-11-29)
El botón "Nueva renta" (creaba un trato sin inquilino en Captación) se cambió por **"Captar en renta"**: abre el alta de captación (`admin.captaciones.create-from-call?client_id=…&tipo=renta`) con intent `renta_residencial` (comisión 1 mes) → `OperationObserver` pone `target_type=renta` → la captación cae en Rentar → Captar.
