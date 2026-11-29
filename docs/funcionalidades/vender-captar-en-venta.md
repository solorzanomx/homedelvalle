# Vender → Captar y En venta: "en qué va y qué sigue"

**Qué resolvió (2026-11-29):**
- **Bugs:** el buscador del tablero de Captar mandaba `search` y el controlador leía `q` (no filtraba nada); "días en etapa" contaba desde la creación; el tipo salía crudo ("Venta_constructor"); la ficha de una operación sin cliente tronaba a medias; **"Crear captación" en una tarjeta sin ficha creaba OTRA operación** (duplicado); etiquetas de etapa sin acento.
- Ver también: leads de renta sin correo que se pegaban al primer cliente sin correo y creaban captaciones repetidas → `docs/funcionalidades/trato-de-renta.md`.

## Cómo queda
| Qué | Dónde |
|---|---|
| Tarjeta de Captar: **"Sigue:"** (primer pendiente del checklist de su etapa, o el paso típico), días **en la etapa** (rojo > 14), aviso **"N captaciones de esta persona"**, botón **Completar ficha** si no tiene | `CaptacionAdminController::pipeline` (`$diasEnEtapa`, `$porCliente`, eager `checklistItems.template`), `admin/captaciones/pipeline` |
| **Completar ficha reutiliza la operación** (y su inmueble): `?operation_id=` → `CaptacionIntakeService::operacionReutilizable/completarOperacion` | `CreateCaptacionFromCall` (`#[Url] operation_id`), `CaptacionIntakeService` |
| Números y gráfica de acuerdos **plegados**; selector de asesor en ancho normal | `pipeline.blade.php` |
| Ficha de operación: tarjeta **"Para pasar a X te falta N"** (pendientes primero, marcables); pestaña "Historial" | `operations/show.blade.php` |
| Etapas con acento (Revisión de documentos, Avalúo, Publicación…) | `Operation::STAGES`, `RentalProcess::STAGES` |

## INVARIANTES
- Toda alta de captación con `operation_id` de una captación activa sin ficha **reutiliza** esa operación; nunca crea otra.
- "Días en etapa" = desde el último `OperationStageLog` hacia la etapa actual (si no hay, desde la creación).
- Las etiquetas de `STAGES` son solo para mostrar: nunca comparar contra el texto.
