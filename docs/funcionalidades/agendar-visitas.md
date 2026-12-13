# Agendar visitas — confirmación por correo y la fecha pasada

> 2026-10-01. Lee esto antes de tocar cualquiera de los 4 lugares desde donde se puede agendar una
> visita, o `VisitSchedulingService`.

## Qué resuelve
Hay **4 pantallas independientes** que agendan una visita (cada una crea una `Interaction` tipo
`visit` y, salvo que se desmarque la casilla, manda de inmediato un correo "Tu visita está
agendada"):

| Dónde | Controlador | Requiere |
|---|---|---|
| Ficha de cliente | `ClientController::storeInteraction` | `Client` ya existente |
| Ficha de propiedad | `PropertyController::scheduleVisit` | `client_id` existente |
| Ficha de captación | `Admin\CaptacionAdminController::scheduleVisit` | `Captacion` |
| Ficha de lead sin convertir | `Admin\FormSubmissionController::scheduleVisit` | `FormSubmission` (vía `VisitSchedulingService::createVisitForLead`, sin `Client`) |

## ⚠️ Incidente real 2026-10-01 — correo de confirmación con fecha ya pasada
Yarlin (un lead de Inmuebles24) ya había visitado un departamento el 26 de septiembre, quedó
confirmada y dejó feedback real (le gustó, 5/5 al asesor). El 1 de octubre, Ana Laura reabrió el
formulario original del lead (sin darse cuenta de que ya tenía una visita completada) y usó
"Agendar visita" de nuevo — pero la fecha en el campo quedó en "26 de septiembre". **Ninguna de
las 4 pantallas validaba que la fecha fuera hoy o futura**, así que el sistema creó una visita
nueva con esa fecha pasada y le mandó a Yarlin, el mismo día, un correo de "tu visita está
agendada" para un día que ya vivió — confuso y poco profesional para alguien que ya dio su opinión
de la visita real.

**Arreglo**: los 4 lugares ahora validan `scheduled_at_date` con `after_or_equal:today` (con un
mensaje claro en español, no el default de Laravel) — agendar con una fecha ya pasada ahora se
rechaza con error de validación, en vez de crear la visita y mandar el correo igual.

## Lo que esto NO resuelve (a propósito, fuera de alcance de este fix)
- **No impide agendar una segunda visita** para un lead/cliente que ya tiene una visita
  completada/confirmada — puede haber razones legítimas (segunda visita, otra propiedad). Si se
  quiere advertir de eso también, es una decisión de UX aparte (¿bloquear? ¿solo avisar?), no se
  tocó aquí.
- No valida que la hora tenga sentido (ej. agendar a las 3am) — solo la fecha.

## Mapa de archivos
| Qué | Dónde |
|---|---|
| Las 4 validaciones (`after_or_equal:today`) | `PropertyController::scheduleVisit`, `Admin\CaptacionAdminController::scheduleVisit`, `Admin\FormSubmissionController::scheduleVisit`, `ClientController::storeInteraction` |
| El envío real del correo de confirmación | `App\Mail\V4\Mailables\CitaMail` (nueva visita) / `RecordatorioCitaMail` (reenvío/recordatorio) |
| Creación de la `Interaction` para un `Client` ya existente | `VisitSchedulingService::createVisit()` |
| Creación de la `Interaction` para un lead sin convertir (`FormSubmission`) | `VisitSchedulingService::createVisitForLead()` |
| Tarjeta "Visitas" (historial + agendar) en la ficha de un lead | `resources/views/admin/form-submissions/show.blade.php`, sidebar — ver abajo |

## Ficha del lead: "Visitas" vive en el sidebar, en orden lógico (2026-10-02)
Pedido real de Alejandro: la tarjeta "Visitas" aparecía como el primer bloque del área central
de `/admin/form-submissions/{id}` — se movió al sidebar derecho. El formulario de "+ Agendar
visita" (fecha, hora, duración, asesor) viene **abierto por default** cuando el lead todavía no
tiene ninguna visita — un clic menos para el caso más común.

El sidebar completo quedó reordenado siguiendo el flujo real de trabajar un lead — **Temperatura
→ Contactar (WhatsApp + correo con respuesta IA) → Visitas → Checklist de requisitos (si es
inquilino) → Convertir a cliente → Estado del lead** (el select + tag/registrado/contactado,
que es bitácora, no una acción, así que va al final). Antes, "Responder por WhatsApp" y "Enviar
por correo" vivían enterrados hasta el fondo, adentro de la tarjeta "Estado del lead" — ahora son
su propia tarjeta "Contactar", justo después de ver qué tan urgente es el lead.

El selector **"Inmueble a visitar" ya preseleccionaba** el inmueble por el que llegó el lead
(`$propiedadLocal`, detectado de `payload.propiedad_local_id` en leads de Inmuebles24) — eso no
es nuevo, solo se le agregó una nota visible ("Preseleccionado — es el inmueble por el que
llegó...") para que quede claro que se puede cambiar si la visita es de otro inmueble.

## Confirmación = recordatorio del mismo día, y cambiar / cancelar / borrar (2026-12-04)
**Decisión de Alejandro:** la confirmación sirve como **recordatorio el mismo día de la cita** (a los clientes se les
olvida). Dos momentos, iguales en correo y WhatsApp:

| Momento | Qué se manda | ¿Pide confirmar? |
|---|---|---|
| Al agendar | "Tu visita quedó agendada": fecha, dirección, asesor + **guardar en su calendario** | No |
| El día de la cita | "¿Nos vemos hoy a las 4?" con ligas **Confirmo / Necesito cambiar** | Sí |

- Correo al agendar (`CitaMail`, automático, con el candado del modo prueba) lleva el **evento .ics adjunto** y ligas
  Google / iPhone-Outlook (`VisitaCambios::googleCalendar`, `/visit/{token}/calendario.ics` público, `VisitResponseController::calendario`,
  alarma 2 h antes). El correo de las 7:00 (`visits:send-reminders`, ya con Confirmo / Necesito cambiar) es el
  respaldo; WhatsApp es el canal principal. `Interaction::whatsappAvisoMessage` (con liga al calendario),
  `whatsappReminderMessage` (con ligas confirm/reschedule), `whatsappNuevaFechaMessage`; `whatsappConfirmationMessage`
  (botones viejos del CRM) manda el recordatorio si la cita es hoy y el aviso si no. wa.me siempre con 52 (`waUrl`).
- App: al agendar se abre la visita con "Mandar el aviso"; el día de la cita, "Recordatorio para confirmar"; el aviso de
  las 9:00 dice "Tienes N citas hoy: mándales el recordatorio". Estados en `SeguimientoMovil::estadoCita`.
- **Cambiar fecha / cancelar / borrar — UNA regla para app y CRM: `App\Support\VisitaCambios`.**
  `reprogramar`: nunca en el pasado (fecha y hora), no si ya se hizo; limpia `confirmed_at`, `reminder_sent_at` (el
  correo de las 7:00 sale para la nueva fecha), `reschedule_requested_at` y una cancelación; registra `cambio_fecha`
  con de → a; avisa al dueño (`AvisosDueno::visitaReprogramada`). `cancelar`: `outcome = 'cancelada'` (lo saltan
  opinión y recordatorios) + `AvisosDueno::visitaCancelada`. `borrar` ("me equivoqué"): solo si a la persona no le
  llegó nada (`ENVIOS_A_LA_PERSONA`), sin confirmación ni opinión.
- CRM: `admin/visitas/_acciones` (ficha del lead y línea de tiempo del cliente) con 📅 Cambiar fecha, ✕ Cancelar /
  🗑 Borrar, 💬 Avisarle la nueva fecha / la cancelación (reutiliza `movil.visita.enviar`) e historial 📨.
  Rutas `visitas.fecha|cancelar|borrar` (`Admin\VisitaAdminController`, auth + viewer).
- **Página "Tu visita" `/visit/{token}`** (`VisitResponseController::pagina`, `visit-response/visita`): foto, dirección
  completa con mapa, fecha, quién atiende, ✓ Confirmo mi asistencia (POST), cambiar fecha, WhatsApp al asesor y
  "guardar en mi calendario" (secundario). Es la liga de TODOS los WhatsApp (aviso, nueva fecha, recordatorio:
  `Interaction::urlVisita`). **INVARIANTE: abrir una liga nunca confirma** — WhatsApp (vista previa al pegar el mensaje)
  y los filtros de correo abren las ligas solos; `GET /visit/{token}/confirm` (correos viejos) muestra la página y
  solo `POST` confirma. Antes el GET confirmaba y el aviso abría un evento .ics (2026-12-04, reporte de Alejandro).
- **WhatsApp en el CRM** (`admin/visitas/_acciones`): en toda visita futura abierta, confirmada o no, "💬 Mandar aviso de
  la cita" (o "recordatorio para confirmar" el día de la cita sin confirmar), registrado en `envios`. Ya no hay el botón
  wa.me suelto dentro de "sin confirmar" (desaparecía al confirmarse y no dejaba registro).
- **El cliente ve al RESPONSABLE, no a quien agendó** (`Interaction::asesor()` = responsable activo del lead
  `assigned_to` o del cliente `assigned_user_id`; si no hay, `user_id`): página "Tu visita" (nombre y WhatsApp), mensajes
  de WhatsApp, calendario, correos de cita/recordatorio y avisos al teléfono. La respuesta con IA y las plantillas de
  WhatsApp se firman con `LeadResumen::responsable()`. Así otra persona del equipo puede preparar todo por él/ella.
- **Visita que ya pasó = se cierra, no se confirma.** "¿Cómo le fue?" (app y CRM, `admin/visitas/_acciones` postea a
  `movil.visita.termino` con `volver=1`) marca `completed_at` y, si llegó, también `confirmed_at` (asistió = confirmó).
  Los botones de "Enviar confirmación" del CRM solo salen para visitas futuras sin cerrar.
- **INVARIANTE:** todo cambio de fecha pasa por `VisitaCambios::reprogramar` (no `update(['scheduled_at'])` suelto):
  ahí están la regla de no-pasado, el reinicio del recordatorio y el aviso al dueño.

## Confirmar sin clic, no llegó y lo está pensando (2026-12-13)
- **Recordatorio que se confirma respondiendo** (`Interaction::whatsappReminderMessage`: «Respóndeme *SÍ*…»; la liga
  queda para mapa / cambiar hora). El asesor marca **✓ Ya me confirmó** (`movil.visita.confirmada`, también en
  `admin/visitas/_acciones` con `volver`), que se registra en `envios` como `confirmo`.
- **`visits:sin-confirmar`** (cada 15 min): visitas sin confirmar entre 45 min y 3 h antes → tarea «📞 Llama para
  confirmar» + push `visitas`, una vez por visita (`interactions.aviso_sin_confirmar_at`).
- **Resultado `pensando`** («🤔 Lo está pensando», `MovilController::RESULTADOS_VISITA`, outcome `visita_pensando`).
- `MovilController::seguimientoDeVisita`: **no llegó** → tarea mañana con `whatsappNoLlegoMessage` (y aviso si ya faltó
  2+ veces), lead con seguimiento mañana y nota; **pensando** → tarea en 3 días con `whatsappPensandoMessage`, lead
  tibio con seguimiento en 3 días. Envíos nuevos `no_llego` y `seguimiento` (app y CRM). `lugarCorto()`: «el depa /
  la casa en {colonia}».

## INVARIANTES — no romper
- Una visita nunca se da por confirmada sola: solo con el botón de la persona en la página o con «✓ Ya me confirmó».
- «No llegó» y «Lo está pensando» siempre dejan una tarea de seguimiento con fecha.
- **`scheduled_at_date` SIEMPRE lleva `after_or_equal:today`** en los 4 lugares — si agregas un
  quinto punto de entrada para agendar visitas, cópialo ahí también. Guardado con test
  (`VisitSchedulingPastDateGuardTest`, verifica por código fuente los 4 archivos).
- El mensaje de error es explícito en español (`'La fecha de la visita no puede ser anterior a
  hoy.'`) — no dejar caer al mensaje default de Laravel sin traducir.

- Cambiar la fecha de una visita también nunca acepta el pasado (`VisitaCambios::reprogramar`, `VisitaAdminController::fecha`
  con `after_or_equal:today`, `MovilController::REGLAS_FECHA`).

## Cómo probarlo
`php artisan test --filter="VisitSchedulingPastDateGuardTest|VisitaCambiosTest"`.
