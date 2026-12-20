# "Mis seguimientos": seguimiento de leads y clientes desde el celular — 2026-12-03

## Para quién y por qué
Para quien da seguimiento solo desde el teléfono y le cuesta la versión completa (pensada para computadora). Cubre
el tramo **desde que entra el lead hasta que se agenda la cita**, y los seguimientos de sus clientes.

## Cómo funciona (`/m`, `MovilController`, `App\Support\SeguimientoMovil`, vistas `resources/views/movil/*`)
- **Hoy te toca** (`/m`): una sola lista, leads y clientes juntos, cada uno con UNA acción:
  visitas de hoy/mañana sin confirmar → leads nuevos sin contactar (suyos o sin responsable) → seguimientos de hoy o
  atrasados (`LeadResumen::aplicarBandeja('hoy')`) → visitas pasadas sin opinión → pendientes (tareas) de hoy/atrasados.
  Buscador por nombre. "Hoy no te toca nadie más 👏" si no hay nada.
- **Lead:** qué quiere en una línea, "👉 qué hacer ahora" (`SeguimientoMovil::accionLead`), **Mandar WhatsApp**
  (mensaje del toque de `LeadWhatsAppMessage`, cuenta como intento con `LeadSeguimiento::registrar`, se lo asigna si no
  tenía responsable), **Llamar**, y al volver **"¿Qué pasó?"**: Me contestó / No contestó / Quiere ver un inmueble
  (→ agendar) / Ya no le interesa. Nota por voz (micrófono del teclado). "Lo tomo yo".
- **Cliente:** WhatsApp, Llamar, Agendar, Nota.
- **Visita:** confirmación por WhatsApp (`Interaction::whatsappConfirmationUrl`), "Ya me confirmó", o después de la
  visita las 3 preguntas (`whatsappFeedbackUrl`).
- **Agendar:** inmueble (el que consultó primero, con foto) → día (próximos 7, sin domingo) → hora → listo
  (`VisitSchedulingService`, mismas confirmaciones y avisos al dueño que el resto del CRM).
- **Me equivoqué:** deshace lo último que registró (30 min): borra la interacción y regresa el lead como estaba.
- **Se instala como app:** "Agregar a pantalla de inicio" (manifest `/m/manifest.webmanifest`, standalone, se llama "Home del Valle").

## v2 (2026-12-03, tras la prueba de Alejandro)
- **Letra normal (16 px)**: quien la usa ya agranda el texto desde la configuración de su celular.
- **Menú arriba: Hoy · Leads · Clientes · Inmuebles** y botón **+ Lead**:
  - Leads: Míos / Nuevos / Toca hoy / Sin respuesta / Todos / Cerrados, búsqueda por nombre o teléfono.
  - Clientes: Míos / Todos, búsqueda; ficha con teléfono, correo, qué hace, presupuesto, zonas, responsable, sus inmuebles.
  - Inmuebles: Todos / Venta / Renta, búsqueda; ficha con fotos deslizables, datos, **Compartir por WhatsApp** (liga
    pública), "Ver como lo ve el cliente", propietario (WhatsApp/Llamar) y sus visitas con la opinión.
  - **+ Lead**: alta rápida (nombre, teléfono, qué quiere, cómo llegó, qué busca), mismo criterio que el alta manual
    del CRM (`FormSubmissionController::ALTA_QUIERE/ALTA_CANAL`, sin acuse automático), asignado a quien lo captura.

## INVARIANTES
- Una decisión por pantalla en el seguimiento, botones con palabras, letra normal (16 px; el usuario la agranda desde su celular). El menú se queda en 4 secciones.
- Toda acción usa la misma lógica del CRM (LeadSeguimiento, LeadWhatsAppMessage, VisitSchedulingService): nada propio.
- Sin nombres de personas en el código: la lista es la del usuario conectado.
- Agendar nunca en fecha/hora pasada.

## Avisos en el teléfono (2026-12-04)
- **Web Push estándar** (`minishlink/web-push` ^11, sin gmp): iPhone 16.4+ con la app en la pantalla de inicio;
  Android con Chrome. Service worker = **archivo fijo `public/hdv-sw.js`** registrado con `scope: '/m/'` (el nginx de aaPanel atiende todo `*.js` directo: como ruta de Laravel `/m/sw.js` daba 404 y el botón nunca salía), suscripciones en
  `push_subscriptions` (una por teléfono), preferencias en `users.push_avisos` (todo prendido por default). En **/m/avisos** se ve qué teléfonos tiene cada quien (modelo e iOS/Android, cuándo se activó, último aviso), con "Quitar"; los admins ven también al equipo. En el CRM, el perfil de cada usuario (`admin/users/show`, pestaña Información) dice "Activados" con sus teléfonos o "No activados".
- **🔔 Activar avisos** en "Hoy": el permiso solo se pide al tocar el botón (iPhone lo exige). Si no está instalada en
  iPhone, explica cómo; si está bloqueado, cómo desbloquear. **/m/avisos**: elegir cuáles y "aviso de prueba".
- Avisos (`App\Support\AvisosEquipo`): lead nuevo (evento `created` de FormSubmission; las altas manuales no avisan)
  a su responsable o a todo el equipo; resumen 9:00 L–V y 9:30 sábado (`push:resumen`, número en el ícono); visita
  confirmada / pidió cambiar fecha; opinión de una visita. Ligas relativas `/m/…`. Se mandan después de responder.
- Claves VAPID: `php artisan push:claves` → `WEBPUSH_PUBLIC_KEY` / `WEBPUSH_PRIVATE_KEY` en `.env` (nunca en el repo).
  Cambiarlas obliga a todos a reactivar. Al equipo, no a clientes: no pasa por el modo prueba.

## Contexto del lead y respuesta con IA (2026-12-04)
- **Tarjetas de Hoy y Leads** con 3 renglones: qué quiere (`LeadResumen::queQuiere`), datos clave (`LeadMovil::linea`:
  presupuesto/renta, recámaras, cuándo…) y de dónde viene (`LeadMovil::deDonde`: «Del anuncio X (Inmuebles24)», «Usó la
  calculadora…»), con la foto del inmueble que consultó (`SeguimientoMovil::contexto`).
- **Ficha del lead**: «Lo que pidió» (su mensaje tal cual, datos clave ordenados por utilidad, 🧭 situación =
  `payload.ai_situacion` o `LeadSituacion::para()['busca']`), «El inmueble que vio» y «Otras opciones que le pueden
  cuadrar» (`LeadMovil::parecidos`: solo compradores/inquilinos, disponibles, misma operación y familia de tipo, precio
  ±20% de su presupuesto o del anuncio; sin precio de referencia no sugiere nada).
- **✨ Escribir respuesta con IA** → `MovilController::leadIA` usa el MISMO `AILeadClassifierService::suggestReply` del
  CRM (mismas reglas: corto, sin repreguntar, firma con el nombre del asesor) y guarda en `payload.ai_respuesta` /
  `ai_situacion` (el CRM y el teléfono ven la misma). Parámetro nuevo `$ajuste` para «🔁 Otra versión» / «✂️ Más corto»
  (`MovilController::AJUSTES`). Pantalla `/m/lead/{id}/responder`: texto editable + casillas para agregar ficha PDF del
  inmueble que vio, opciones parecidas (con liga pública) y la guía «Herencia sin testamento» (tema sucesión).
- **Enviar**: WhatsApp abre wa.me con el texto (cuenta como intento, igual que el botón de WhatsApp, `abrirWhatsApp`);
  correo por `EmailService` con registro en `Message` (reutiliza `FormSubmissionController::buildLeadReplyEmailHtml`).
  **INVARIANTE:** nunca se manda solo; el correo respeta el modo prueba (si está detenido, la pantalla lo dice y no
  ofrece el botón). Propietarios: sin PDF de Propuesta de Servicios aquí (necesita una Captación), solo el mensaje.

- **Ficha como ARCHIVO por WhatsApp** (`movil/_compartir_pdf`): «📎 Mandar la ficha como archivo» en la respuesta y en
  la ficha del inmueble. Usa el menú de compartir del teléfono (`navigator.share` con el PDF). **INVARIANTE:** el PDF se
  baja al abrir la pantalla, no al tocar (iPhone solo permite compartir dentro del gesto), desde
  `/m/inmueble/{id}/ficha.pdf` (mismo dominio; guardado en `storage/app/fichas-movil/{id}-{updated_at}.pdf`). Si el
  teléfono no comparte archivos, el botón abre el PDF. Con archivo listo se desmarca la liga de la ficha en el texto.
- **Aviso de lead nuevo → respuesta lista**: `AvisosEquipo::leadNuevo` corre al terminar la petición/comando; si el
  lead tiene responsable con avisos activos, escribe la respuesta con IA firmada por esa persona
  (`prepararRespuesta`, solo si tiene teléfono o correo, nunca si ya hay una) y el aviso abre `/m/lead/{id}/responder`
  («· respuesta lista ✨»). Sin responsable: abre el lead con `?ia=1` y la escribe al abrir, firmada por quien lo tome.
  Costo de IA solo si alguien va a recibir el aviso. **Probar en el servidor:** `php artisan push:prueba-lead` (lead ficticio por el camino real, `--sin-responsable` para simular portal, `--usuario=correo`) y `--borrar` para quitarlo.

- **2026-12-04 (correcciones):** (a) los leads de portales (`SyncEasyBrokerLeads`, `Inmuebles24LeadImporter`) se crean
  con `withoutEvents` (sin acuse por correo) y por eso NO avisaban: ahora llaman `AvisosEquipo::leadNuevo($lead)`
  explícito; `esNuevoDeVerdad` descarta spam y solicitudes de EasyBroker de más de 48 h (el sync trae historial).
  (b) Service worker con **scope `/m` sin diagonal**: con `/m/` la pantalla Hoy (`/m`) quedaba fuera y salía "No se
  pudieron preparar los avisos". (c) **Jalar para actualizar** en todas las pantallas y recarga sola al volver a la
  app tras 1 min (solo listas: `body[data-recargar]`). (e) En Hoy los leads nuevos van del más reciente al más viejo y el filtro "Míos y sin asignar" de Leads incluye los que no tienen responsable (los de portales no salían). (d) La tarjeta ya no muestra datos técnicos de portales
  (fecha/código/portal de origen); `LeadMovil::linea` solo usa datos útiles.

## Citas de hoy y "Terminó la visita" (2026-12-04)
- **📅 Citas de hoy** arriba de Hoy (`SeguimientoMovil::citas`): TODAS las visitas del día (confirmadas o no; antes una
  confirmada desaparecía de Hoy), suyas, de sus leads/clientes o sin asesor, por hora, con foto y estado
  (`estadoCita`: por confirmar / confirmada / pasó → márcala / terminó · falta cuestionario / ya opinó / no llegó).
  Las por confirmar de MAÑANA siguen como pendiente; las pasadas sin cerrar de días anteriores, como "pregúntale".
- **Terminó la visita** (aparece desde 1 h antes de la cita): 😊 Le interesó / 🔁 Quiere ver otro / 😐 No le interesó /
  ✋ No llegó → `completed_at` + `outcome` (`visita_interesado|visita_otra|visita_no_interesado|no_asistio`; `no_asistio`
  es el valor que `visits:pedir-opinion` ya salta). Si tiene correo y el modo prueba lo permite, el cuestionario sale por
  correo; si no, botón **Mandar el cuestionario por WhatsApp** (`visitaCuestionario`: marca `feedback_requested_at`
  para que el automático no lo repita). Con interés: **⭐ hacerlo cliente** (`visitaCliente` = mismo
  `LeadConversionService::convert` + `processNewClient` del CRM; propietarios → CRM) y **📅 Agendar otra visita**.
  Al responder, la opinión le llega al asesor (aviso) y al dueño (`AvisosDueno`), como ya funcionaba.

## Pestaña Citas: la visita completa (2026-12-04)
- **Menú: Hoy · Citas · Leads · Clientes · Inmuebles.** `/m/citas`: Próximas (Hoy / Mañana / Esta semana / Después),
  **Por cerrar** (pasaron en los últimos 30 días sin marcarse terminadas, con número), Pasadas, y "Del equipo" (todas).
- **La cita muestra UN paso según su estado** (`movil/visita`): por confirmar → pedir confirmación (WhatsApp/correo) +
  Ya me confirmó; confirmada hoy → recordatorio por WhatsApp; pidió otra fecha → Cambiar la fecha; fecha cambiada →
  avisar la nueva fecha; cancelada → avisarle + ponerle otra fecha; desde 1 h antes → ¿Cómo le fue?; terminada →
  cuestionario (WhatsApp/correo) + hacerlo cliente / otra visita. Siempre: Llamar, Cambiar fecha, Cancelar.
- **Envíos** (`MovilController::visitaEnviar`, `movil/_envio`): WhatsApp con los textos de `Interaction`
  (`whatsappConfirmationMessage|ReminderMessage|CancelMessage|FeedbackMessage`, todos por `waUrl` con **52**: antes la
  confirmación iba sin 52 y abría otro número); correo solo confirmación/nueva fecha (`VisitSchedulingService::
  sendConfirmationEmail` = CitaMail) y cuestionario (`VisitFeedbackRequestMail`), con el candado `ModoPrueba::permitido`
  (si está detenido la pantalla lo dice). Recordatorio y cancelación solo WhatsApp (el recordatorio por correo ya sale
  a las 7:00 con `visits:send-reminders`, que ahora salta las canceladas). "Terminó" ya NO manda el correo solo: ella elige.
- **Registro**: `interactions.envios` (JSON `[{tipo, via, at, user}]`, `registrarEnvio/ultimoEnvio/enviosTexto`) → "✓ Enviado
  por WhatsApp hoy 5:10 pm" bajo cada botón, "Lo que le has mandado" en la cita y 📨 en la línea de tiempo del cliente.
- **Día y hora** (parcial `movil/_dia_hora`, en Agendar y en Cambiar fecha): atajos de los próximos 7 días **con domingo** + **📅 calendario** (`otro_dia`, cualquier fecha, `min` = hoy), horas 9–19 + "otra hora"; el calendario manda sobre el atajo (`MovilController::cuando`). **Cambiar fecha** (`visitaFecha`): nunca en el pasado
  (`after_or_equal:today` + hora futura); limpia `confirmed_at`, `reminder_sent_at`, `reschedule_requested_at`.
  **Cancelar** = `outcome = 'cancelada'` (ya lo saltan opinión y recordatorios).

- **Un teléfono = una suscripción** (2026-12-04): al suscribirse se borran las demás del mismo usuario con el mismo
  navegador (`MovilController::suscribir`), y el layout da de baja el service worker viejo con scope `/m/` (cada registro
  tenía su propia suscripción → avisos dobles y "2 teléfonos" tras el cambio de scope).

## Pendientes (fase 2)
- Entrar sin contraseña con liga por WhatsApp si se cierra la sesión.


## Misma regla de seguimientos que Hoy (2026-12-20)
**Seguimientos de leads = UNA regla** (`LeadResumen::seguimientos($user)`, 2026-12-20): bandeja «hoy» (hoy o vencidos), míos = asignados a mí **o sin responsable**. La usan Hoy (cifra = conteo real, lista de los 15 más atrasados + «Ver los N»), la app /m (hasta 100) y el aviso de Tareas; la bandeja con `responsable=mios` cuenta igual. Antes: Hoy decía «15 vencidos» con 45 reales y la app cortaba en 30 sin los sin responsable. Tareas canceladas no cuentan en ninguna pantalla.
