# Dashboard "qué hago hoy"

**Qué resolvió (2026-11-29):** el dashboard contaba **clientes** como si fueran leads ("Leads esta semana", "Leads sin contactar", "+ Nuevo Lead" → alta de cliente). Desde 2026-07-17 un lead se queda como `FormSubmission` hasta calificarlo, así que los leads reales y su seguimiento (cadencia 0/3/7/14) no aparecían. Además: tareas de todo el equipo mezcladas, nada del negocio #1 (predios → constructoras), pipeline como lista plana de etapas, el `wa.me/52…` duplicaba el 52 y la etiqueta style anidada descartaba la regla del saludo.

## Qué muestra
| Bloque | Fuente |
|---|---|
| **Números del mes** (cada uno lleva a la lista filtrada): leads por origen, % contactados en <24 h (`contacted_at − created_at`), leads del mes ya clientes, operaciones cerradas | `LeadResumen::ORIGENES/aplicarOrigen`, `FormSubmission`, `Operation` |
| **Hoy**: visitas de hoy y mañana (cliente o lead, con estado de confirmación), seguimientos de leads (bandeja `hoy`), tareas vencidas y de hoy (**mías**; admin puede ver el equipo con `?equipo=1`), aviso de documentos por revisar | `Interaction` visit, `LeadResumen::aplicarBandeja('hoy')`, `Task`, `DocumentReviewInbox::count()` |
| **Leads por contactar** (bandeja `por_contactar`) con 💬 (cuenta como intento) | `LeadResumen` |
| **Actividad reciente** de clientes y leads (intentos con su resultado) | `Interaction` con `client` o `formSubmission` |
| **Predios → constructoras**: Analiza tu predio sin atender, prospectos Interesados, respuestas/cartas del mes | `FormSubmission` LEAD_ANALIZA_PREDIO, `PredioProspecto`, `payload->origen` Carta |
| **Tratos estancados**: activos sin cambio de etapa en 14+ días (`operation_stage_logs`, si no hay log, desde que se creó), los más parados primero | `DashboardController::DIAS_ESTANCADO` |
| **Rentas que vencen** en 60 días | `RentalProcess::expiringSoon(60)` |

## Mapa de archivos
`app/Http/Controllers/Admin/DashboardController.php`, `resources/views/admin/dashboard.blade.php`, `tests/Feature/DashboardHoyTest.php`. Ruta `admin.dashboard`.

## INVARIANTES
- **Seguimientos de leads = UNA regla** (`LeadResumen::seguimientos($user)`, 2026-12-20): bandeja «hoy» (hoy o vencidos), míos = asignados a mí **o sin responsable**. La usan Hoy (cifra = conteo real, lista de los 15 más atrasados + «Ver los N»), la app /m (hasta 100) y el aviso de Tareas; la bandeja con `responsable=mios` cuenta igual. Antes: Hoy decía «15 vencidos» con 45 reales y la app cortaba en 30 sin los sin responsable. Tareas canceladas no cuentan en ninguna pantalla.
- **Leads = `FormSubmission`** con los mismos criterios que la bandeja (`LeadResumen::aplicarBandeja`). Nunca volver a contar `Client` como lead.
- "+ Nuevo lead" → `admin.form-submissions.create`; "+ Nuevo cliente" aparte.
- Tareas y seguimientos: **míos por default** (o sin asignar); el equipo solo admin con `?equipo=1`.
- Sin etiqueta style dentro de `@section('styles')` (test).
- Sin consultas por renglón (≈15 consultas en total, sin contar caché).

## Pendientes / ideas
- Ajustar `DIAS_ESTANCADO` por tipo (una captación en "Lead" vs. una venta en "Publicación" envejecen distinto).
- "Contactados en <24 h" usa `contacted_at`; leads viejos sin ese dato cuentan como no contactados.

## Visitas en "Mi día" (2026-12-04)
- Canceladas fuera. Estado por visita: No llegó · Terminó (· opinó ⭐) · **Por cerrar** (ya pasó y nadie marcó cómo le
  fue) · Confirmada · Pide reagendar · Sin confirmar. Las cerradas van al final, atenuadas, y **no cuentan** como
  pendientes. Se cierran con "¿Cómo le fue?" en la ficha del lead/cliente o en la app (ver agendar-visitas.md).

