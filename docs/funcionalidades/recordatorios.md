# Recordatorios de seguimiento: iguales en leads y clientes (2026-12-15)

## Qué resuelve
Caso real: «el depa se desocupa en enero, háblame entonces». Antes:
- **Leads:** solo una fecha (`next_follow_up_at`) sin motivo; la cadencia la reemplazaba al registrar otro intento; se
  borraba al cerrar o mandar a nutrición; no pasaba al cliente al convertir; no salía en Tareas.
- **Clientes:** un «📋 Tarea» escondido (título/fecha/prioridad), sin relación con lo de leads.

## Cómo funciona
- **Tarjeta «📅 Recordatorios»** (`partials/_recordatorio`), la misma en la ficha del lead (barra lateral) y del cliente
  (botón «📅 Recordatorio» de la franja). Atajos 1 semana / 1 mes / 3 meses / inicio del mes siguiente, fecha, **motivo**
  (obligatorio: es lo que verás ese día), responsable. Lista los pendientes con ✓ (ya le hablé) y ✎.
- En leads: **«⏸ Me pidió que le hable después»** = contestó (`unanswered_attempts = 0`, `responded_at`), la cadencia
  espera hasta esa fecha (`next_follow_up_at`).
- Un recordatorio es una **tarea** (`tasks.tipo = recordatorio`, `form_submission_id` o `client_id`) con el WhatsApp listo:
  sale en Tareas (etiqueta «Recordatorio»), Hoy, la app y el aviso de la mañana; el «Próximo» del lead muestra
  «📅 motivo». Si se puso con **30+ días** de anticipación, la app lo avisa **un día antes** (`paraAvisarManana`).
- Al **convertir** el lead (y los repetidos que adopta) sus recordatorios pasan al cliente; al **unir repetidos** pasan al
  principal. La siguiente fecha automática del lead queda en «Siguiente toque automático · cambiar».

## Mapa de archivos
`app/Support/Recordatorios.php`, `app/Http/Controllers/RecordatorioController.php` (`recordatorios.store`),
`resources/views/partials/_recordatorio.blade.php`, migración `2026_12_15_190000_recordatorios_en_tareas`, `Task`
(`formSubmission`, `es_recordatorio`), `LeadResumen::proximo`, `FormSubmissionsTable`, `LeadConversionService`,
`LeadDuplicado`, `SeguimientoMovil`, `TaskController` (`formSubmission` en la lista), `tasks/_fila`.

## INVARIANTES
- La cadencia (`LeadSeguimiento`), la nutrición y cerrar un lead **nunca** tocan tareas: un recordatorio solo se cierra a mano.
- Motivo obligatorio; fecha siempre después de hoy.
- `form_submission_id` con `nullOnDelete` (nunca cascada).
- Las dos fichas incluyen el MISMO parcial (prueba `RecordatoriosTest`).
