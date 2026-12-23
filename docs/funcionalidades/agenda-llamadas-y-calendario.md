# Llamadas y videollamadas con hora + Calendario de trabajo (2026-12-20)

**Qué resuelve.** En leads y clientes solo se podía agendar visita o un recordatorio por día (sin hora). Ahora se agenda una **llamada o videollamada con día y hora**, y Tareas tiene un **📅 Calendario** de día, semana y mes que junta tareas, recordatorios, visitas, llamadas y seguimientos de leads.

## Lo que hace
- Tarjeta **📞 Llamadas y videollamadas** (misma en ficha de lead, de cliente y en la app): modalidad, 3 horarios libres sugeridos, fecha/hora/duración, liga de la videollamada («Crear liga de Meet ↗» abre una sala nueva), motivo y responsable.
- **Choques:** avisa si se empalma con otra llamada, una visita (60 min) o una tarea con hora del mismo responsable; deja «Agendar de todas formas».
- **Confirmarle al cliente:** 💬 WhatsApp con mensaje listo (EstiloMensajes, termina con pregunta) o ✉️ correo con el evento de calendario (.ics, alarma 10 min) por EmailService + `ModoPrueba::manual`. Queda en `envios`.
- **Resultado:** ✓ Hablamos / No contestó / Cancelar (+ nota). En un lead entra a la cadencia (`LeadSeguimiento::registrar` contesto / llamada_sin_respuesta); en un cliente, «Hablamos» deja una Interaction `call`.
- **Aviso al celular** 10 min antes (`llamadas:avisar` cada 5 min, tipo de aviso «llamadas»).
- **Hoy (CRM) y la app** muestran las llamadas del día arriba, con 📞/🎥.
- **Calendario** (`/tasks/calendario?vista=dia|semana|mes&quien=`): clic en un hueco → agendar llamada (buscando lead/cliente) o tarea; arrastrar llamadas y tareas para moverlas (las visitas no: tienen sus reglas en `VisitaCambios`); en celular abre en Día.
- **Feed privado .ics** (`/calendario/{token}.ics`) para suscribirse desde Google Calendar o el iPhone; se renueva en el calendario.
- Tareas y recordatorios aceptan **hora opcional** (`tasks.hora`, «HH:MM»; sin hora = todo el día).

## Mapa de archivos
- `app/Support/Llamadas.php`, `app/Support/Calendario.php`
- `app/Http/Controllers/LlamadaController.php`, `app/Http/Controllers/CalendarioController.php`
- `resources/views/partials/_llamadas.blade.php`, `resources/views/tasks/calendario.blade.php`, `resources/views/emails/llamada-agendada.blade.php`
- `app/Console/Commands/LlamadasAvisarCommand.php` (+ `routes/console.php`)
- Migración `2026_12_20_120000_llamadas_agendadas_y_calendario` (interactions: modalidad, meeting_url, duracion_min; tasks: hora; users: calendario_token)
- Tocados: Dashboard (Tu día), SeguimientoMovil::hoy, TaskController (hora), Recordatorios (hora), LeadResumen/ClienteResumen (último contacto), AvisosPush::TIPOS.
- Pruebas: `tests/Feature/LlamadasYCalendarioTest.php`. Ayuda: `agenda-llamadas-y-calendario.md`.

## INVARIANTES
- Llamada = `Interaction type = 'llamada'`. **Agendarla no es contactar**: se excluye de «último contacto» (lead y cliente) y del filtro «sin contacto N días»; lo que cuenta es su resultado.
- En un lead, la llamada es su próximo seguimiento (`next_follow_up_at` = hora de la llamada; se actualiza al moverla). El calendario no la cuenta doble en «seguimientos de leads».
- Nunca en el pasado (validación en store/cambiar/mover).
- Correo al cliente solo manual y por `EmailService` (modo prueba). El .ics al cliente no lleva datos internos.
- El feed solo responde con un token de 40 caracteres de un usuario activo; renovarlo invalida el anterior. Lleva nombres de clientes: es privado.
- Rutas del calendario ANTES de `Route::resource('tasks')` (si no, `tasks/calendario` cae en `tasks.show`).

## Google Calendar: llamadas, videollamadas (con Meet) y visitas (2026-12-22)
- Cada 📞 llamada, 🎥 videollamada y 🏠 visita con hora se crea sola en el Google Calendar de quien la atiende:
  - llamadas: el responsable (`user_id`);
  - visitas: `Interaction::asesor()`.
- Lo dispara el **modelo** `Interaction` (`created`/`updated`/`deleted` → `GoogleMeet::alCrear/alCambiar/alBorrar`). Por
  eso cuenta cualquier camino: CRM, app, formulario de visita, calendario y `VisitaCambios`. No llames a `GoogleMeet`
  desde pantallas.
- **Videollamada sin liga pegada:** el evento lleva sala de Meet y la liga se guarda en `meeting_url`. Si se pegó una
  liga de Zoom o Teams, el evento se crea sin Meet y con esa liga.
- **Cambiar la hora** (`scheduled_at`) mueve el evento. **Cancelar** (`outcome` cancelada/cancelled/llamada_cancelada) o
  **borrar** lo quita, y limpia `google_event_id`; si después se reprograma, se vuelve a crear. Lo terminado se queda
  en Google como historial.
- Solo se crea para lo que es a futuro (desde 1 h antes). Lo que ya estaba agendado antes de conectar se sube con
  `php artisan google:sincronizar-agenda --dry-run`, y luego sin `--dry-run`.
- Conexión:
  - cuenta de servicio con **delegación de todo el dominio** y el permiso `https://www.googleapis.com/auth/calendar.events`
    (admin.google.com);
  - **Google Calendar API** habilitada en el proyecto de ESA cuenta (console.cloud.google.com);
  - mismo JSON que Drive (`services.google_calendar.credentials_path`), actuando como el correo del responsable, que
    debe ser `@homedelvalle.mx` (`GOOGLE_WORKSPACE_DOMAIN`);
  - se apaga con `GOOGLE_MEET_ACTIVO=false`;
  - para probarla: `php artisan google:probar-meet correo@homedelvalle.mx`.
- INVARIANTES:
  - `sendUpdates=none` siempre. Google nunca le escribe al cliente; lo que le llega es el WhatsApp o el correo del CRM,
    que pasan por el modo prueba. No agregues al cliente como invitado.
  - Nunca bloquea: si Google falla, se agenda igual y el aviso dice el motivo.
  - En pruebas nunca se toca Google (`disponible()` es false con `runningUnitTests`, salvo el servicio simulado).
- Mapa:
  - `app/Support/GoogleMeet.php` y `Interaction::booted`;
  - comandos `ProbarGoogleMeet` y `SincronizarAgendaGoogle`;
  - migración `2026_12_22_180000` (columnas `google_event_id` y `google_calendar` en `interactions`);
  - `config/services.php` (`google_calendar`) y `partials/_llamadas`;
  - `tests/Feature/GoogleMeetTest.php`, con Google simulado.

## Pendientes
- Tareas con hora y recordatorios todavía no van a Google Calendar (sí al feed .ics).
- Arrastrar visitas en el calendario respetando `VisitaCambios` (aviso al dueño).
