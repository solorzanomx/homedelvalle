# Visitas: opinión automática, avisos al dueño y promoción del inmueble — 2026-12-03

## Qué resuelve
El flujo era: agendar → confirmación al visitante (correo + botón WhatsApp) → recordatorio a las 7:00 → cuestionario
→ el dueño ve las opiniones en Mi Inmueble. Pero:
- el cuestionario **solo salía si alguien picaba "Solicitar opinión"**, y solo por correo;
- los avisos al dueño venían **apagados**, y el de "visita agendada" **nadie lo mandaba**;
- el resumen semanal solo salía con visitas esa semana y si el dueño ya tenía preferencias guardadas;
- el dueño no veía la promoción completa.

## Cómo funciona ahora
- **`visits:pedir-opinion`** (cada 30 min): visitas de hace 2 a 48 h sin opinión ni solicitud previa, no reagendadas ni
  canceladas → correo `VisitFeedbackRequestMail`, o si no hay correo, **tarea para el asesor con el WhatsApp listo**
  (`Interaction::whatsappFeedbackUrl`, `tasks.source = visita_opinion`). Marca `interactions.feedback_requested_at`.
  Al desplegar, las visitas pasadas se marcan como ya pedidas (no se manda de golpe).
- Fichas de cliente y lead: **"✉️ Pedir opinión"** y **"💬 Por WhatsApp"**, y "Pedida el …".
- **Avisos al dueño** (`App\Support\AvisosDueno`, `AvisoDuenoMail`), solo si tiene Portal y según sus preferencias:
  visita agendada (hook `Interaction::created`, cualquier camino de alta) y opinión nueva (anónima, con el acumulado y
  la frase de precio). Preferencias de visita **prendidas por default** (y en las filas que nadie había tocado).
- **Embudo de promoción** (`App\Support\PromocionInmueble::embudo`): lo vieron (sitio + portales con reporte), apareció
  en búsquedas de portales, se lo enviamos a interesados, preguntaron (leads con `payload.propiedad_local_id` +
  consultas de portales), visitas y opiniones. En **Mi Inmueble** (desde que se publicó y 30 días) y en el
  **resumen semanal** (lunes 8:00, a todo dueño con Portal e inmueble publicado, aunque no haya visitas).
- **Frase para la conversación de precio** (≥ 3 opiniones): "2 de 3 personas que lo visitaron sienten el precio alto".

## INVARIANTES
- Todo correo de este flujo pasa por el Mailer de Laravel (modo prueba: solo al equipo mientras esté prendido).
- Al dueño nunca se le manda nombre, teléfono ni correo del visitante.
- WhatsApp nunca automático: tarea con la liga lista.
- La opinión se pide una sola vez por visita (`feedback_requested_at`).
- Portales sin API (Inmuebles24) cuentan solo si el asesor sube su reporte semanal en la ficha de la propiedad.

## Archivos
`app/Console/Commands/PedirOpinionVisitas.php`, `app/Support/AvisosDueno.php`, `app/Support/PromocionInmueble.php`,
`app/Mail/Portal/AvisoDuenoMail.php` + `emails/portal/aviso-dueno`, `app/Jobs/SendWeeklyPropertySummary.php` +
`WeeklyPropertySummaryMail` + `emails/portal/weekly-property-summary`, `Interaction::booted/whatsappFeedback*`,
`portal/mi-inmueble`, migración `2026_12_03_200000_visitas_opinion_y_avisos_dueno.php`.

## Opiniones por inmueble (2026-12-05)
- `App\Support\OpinionesInmueble::para($property)`: visitas que ocurrieron (sin canceladas/no llegó), opiniones con
  comentario, **pendientes** (pasaron en 30 días y no responden), termómetro (gusto y precio) y la frase de
  `PromocionInmueble::opiniones` (la misma que ve el dueño). **Señal de precio**: ≥2 de las últimas 3 opiniones con
  precio dicen "alto".
- CRM: sección "⭐ Opiniones de las visitas" en la ficha de la propiedad (`properties/_opiniones-visitas`, antes de
  Clientes interesados) con cada comentario, quién visitó (solo equipo) y "💬 Pedirle/Recordarle su opinión"
  (reutiliza `movil.visita.enviar`). App: "⭐ Lo que opinan" en la ficha del inmueble.
- `push:opiniones-semana` (lunes 9:15): al responsable del inmueble (o admins) "Vértiz: 2 opiniones nuevas · todas dicen
  precio alto ⚠".

