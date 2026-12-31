# Tareas: por cuándo toca, mías por default

**Qué resolvió (2026-11-29):**
- **Bug:** las tareas de HOY salían "Vencida" en rojo y contaban como vencidas (`due_date` es fecha a las 00:00 y se comparaba con `isPast()`/`now()`).
- **Bug:** la incidencia que reporta un inquilino desde el Portal se asignaba (tarea y aviso) a `rental->broker_id` — id de la tabla de **brokers externos**, no de usuarios — o sea, a un usuario cualquiera.
- Lista ordenada por fecha de **creación**, con hechas/canceladas mezcladas; no se podía **asignar** a otra persona (siempre quien la creaba); contexto ilegible ("Op #12"); formulario con `Client::all()`/`Property::all()`/`Deal::all()` y 4 estados; sin posponer rápido; etiqueta style anidada.

## Cómo queda
| Qué | Dónde |
|---|---|
| Lista **Mis tareas** (o Todo el equipo / de una persona) agrupada **Vencidas · Hoy · Mañana · Esta semana · Más adelante · Sin fecha** + "Hechas esta semana" plegadas, ordenadas por fecha | `TaskController::index`, `tasks/index`, `tasks/_fila` |
| Cada tarea: cliente, operación (tipo + inmueble), renta o propiedad **con enlace**; marca **Auto** si la creó una automatización/Portal/sistema (`tasks.source`) | `Task::SOURCES`, migración `2026_11_29_180000_add_source_to_tasks` |
| **Posponer** +1 día / +1 semana sin abrirla (desde su fecha, o desde hoy si ya venció) | `TaskController::posponer`, ruta `tasks.posponer` |
| **Alta rápida**: qué, Hoy/Mañana/Próx. semana, **para quién** | `tasks/index` |
| Formulario único (`tasks/_form`): qué, **para quién** (`user_id` = responsable), cuándo, prioridad Normal/Alta/Urgente, "Hecha" al editar, cliente con **buscador** (`api.clients.search`), operación, propiedad. Sin "Deal". Al guardar vuelve a la lista | `tasks/_form`, `create`, `edit` |
| `Task::vencida` = fecha **antes de hoy** y no hecha | `app/Models/Task.php` |

## INVARIANTES
- **Vencida = `due_date < today()`** (nunca `isPast()` sobre una fecha).
- `tasks.user_id` = **responsable** (a quién le toca), no quien la creó. Toda tarea automática pone `source`.
- Nunca usar `rental->broker_id` como usuario: es un broker externo.
- Estados en BD siguen siendo pending/in_progress/completed/cancelled; la UI solo muestra Pendiente/Hecha (`in_progress` cuenta como pendiente).

## Rediseño dinámico (2026-12-15, sistema de diseño)
- **Franja «Tareas · ¿qué hago hoy?»**: vencidas / para hoy / esta semana (llevan al grupo), hechas esta semana, barras de
  hechas por día (L–D) y anillo **«tu día»** = hechas hoy ÷ (hechas hoy + vencidas + de hoy). Se actualizan sin recargar.
- **Marcar hecha sin recargar**: `toggleComplete` responde JSON si `Accept: application/json`; la tarea se va con
  animación y sale «✓ Hecha · Deshacer» (vuelve a abrirla). Sin JS, el formulario funciona igual que antes.
- **Filtros en vivo**: Todas · 💬 WhatsApp listo · 🔥 Urgentes · 👤 Con cliente · ⚙ Automáticas (`data-*` de `_fila`).
- **Semana en tablero** (se recuerda la vista): Vencidas · Hoy … +6 días · Más adelante · Sin fecha; **arrastrar = cambiar de
  día** (`PATCH tasks/{task}/mover`, `fecha` nunca pasada; vacía = sin fecha). Vencidas y Más adelante no reciben.
- **Alta rápida que entiende la fecha**: «hoy», «mañana», «pasado mañana», «el viernes», «en 3 días», «la próxima semana»;
  muestra el día detectado y lo quita del título al guardar.
- INVARIANTE: `posponer` y `mover` también responden JSON; `mover` valida `after_or_equal:today`.


## Misma regla de seguimientos que Hoy (2026-12-20)
**Seguimientos de leads = UNA regla** (`LeadResumen::seguimientos($user)`, 2026-12-20): bandeja «hoy» (hoy o vencidos), míos = asignados a mí **o sin responsable**. La usan Hoy (cifra = conteo real, lista de los 15 más atrasados + «Ver los N»), la app /m (hasta 100) y el aviso de Tareas; la bandeja con `responsable=mios` cuenta igual. Antes: Hoy decía «15 vencidos» con 45 reales y la app cortaba en 30 sin los sin responsable. Tareas canceladas no cuentan en ninguna pantalla.

## El clic lleva al contexto (2026-12-31)
- `Task::destino()` = UNA regla de a dónde lleva una tarea, de lo más específico a lo menos: renta → operación
  (`#ruta` si `source = ruta`) → lead sin convertir → cliente → lead → trato (deal) → broker → contacto histórico →
  inmueble; sin relación → `null` y el título abre editar. Devuelve `url`, `etiqueta` e `ir` («Ir al lead»).
- La usan **Hoy** (`admin/dashboard`, misma fila: título → contexto, ✎, y debajo cliente/lead/broker/histórico/operación), la app
  (`SeguimientoMovil::nombreTarea` = con quién es; `movil/tarea` con «Ver el lead / la persona / Ir al broker»), `tasks/_fila` (título → contexto, **✎** → editar), la vista semana de `tasks/index` (título y nombre con liga,
  `draggable="false"` para no estorbar al arrastrar), `Calendario::eventos` y el botón «Ir a… →» de `tasks/edit`.
- Columnas nuevas `tasks.broker_id` y `tasks.contacto_historico_id` (migración `2026_12_31_180000`, que además liga al lead
  las tareas viejas que solo traían «Lead: …/form-submissions/N» en el texto; `2026_12_31_190000` liga las viejas del
  cuestionario de brokers por el nombre del título y las «Contestó…» de contactos históricos, solo si hay una coincidencia).
- **INVARIANTE:** toda tarea automática guarda su relación en columna, no solo en el texto (nutrición, relación a largo
  plazo, Analiza tu predio, brokers, contactos históricos ya corregidos). `tests/Feature/TareasDestinoTest.php`.
