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
- **Se instala como app:** "Agregar a pantalla de inicio" (manifest `/m/manifest.webmanifest`, standalone).

## INVARIANTES
- Una decisión por pantalla, botones del ancho de la pantalla con palabras, letra ≥ 19 px. No agregar filtros ni menús.
- Toda acción usa la misma lógica del CRM (LeadSeguimiento, LeadWhatsAppMessage, VisitSchedulingService): nada propio.
- Sin nombres de personas en el código: la lista es la del usuario conectado.
- Agendar nunca en fecha/hora pasada.

## Pendientes (fase 2)
- Avisos en el teléfono (push) cuando entra un lead suyo y resumen de la mañana.
- Entrar sin contraseña con liga por WhatsApp si se cierra la sesión.
