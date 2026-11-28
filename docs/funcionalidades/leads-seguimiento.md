# Leads: "qué quiere y qué sigue" + seguimiento de intentos (Fases 1 y 2)

**Qué resuelve (2026-11-28):** los leads (sobre todo los del blog) dejan solo teléfono, no contestan el WhatsApp y se quedaban ahí. El CRM solo marcaba "contactado" la primera vez que se abría WhatsApp: no había registro de cuántas veces se intentó, ni fecha de próximo seguimiento, ni motivo al darlo por perdido. La ficha mostraba el formulario en crudo (`propiedad local id`, `ai resumen`, IP, UTM) y mensajes/visitas/notas en tarjetas sueltas.

## Mapa de archivos
| Archivo | Qué hace |
|---|---|
| `app/Support/LeadSeguimiento.php` | `registrar()` un intento (`RESULTADOS`: whatsapp_enviado, llamada_sin_respuesta, contesto, no_interesa, numero_equivocado) → `Interaction` con `outcome` + actualiza el lead; `cerrar()` con `MOTIVOS_PERDIDO`; `sugerencia()` tras 3–4 intentos |
| `app/Support/LeadResumen.php` | `queQuiere`, `origen`/`grupoOrigen`, `pedido` (payload en español, sin técnicos), `tecnico`, `ultimoContacto`, `proximo`, `duplicados` (correo o últimos 10 dígitos del tel., otros leads y cliente), `timeline` |
| `database/migrations/2026_11_28_230000_add_seguimiento_to_form_submissions.php` | `form_submissions`: `next_follow_up_at`, `unanswered_attempts`, `last_attempt_at`, `responded_at`, `lost_reason`; `interactions.outcome` |
| `Admin\FormSubmissionController` | `show` arma `$resumen`; `registrarIntento` (POST `form-submissions/{id}/intento`), `seguimiento` (PATCH fecha), `updateStatus` con motivo de perdido; `whatsappRedirect` registra el intento |
| `resources/views/admin/form-submissions/show.blade.php` | Franja (qué quiere, de dónde llegó, llegó, último contacto + intentos, próximo), aviso de duplicados, "Lo que pidió" (+ Detalles técnicos plegado), Historial con filtros, tarjeta Contactar con botones de intento, fecha de seguimiento y sugerencia; estado con motivo |
| `tests/Feature/LeadSeguimientoTest.php`, `LeadContactAndReservationTest` | Protegen lo de abajo |
| `database/seeders/help-articles/leads-intentos-y-seguimiento.md` | Manual (slug propio; `seguimiento-de-leads` es el procedimiento oficial, no reutilizar) |

## INVARIANTES
- **Plazos: 1 → 3 → 7 días** según intentos SIN respuesta (`PLAZOS`); al 4.º no se programa y se sugiere correo (si dejó uno real) o cerrar "No responde". **"Contestó" reinicia el contador** y programa +2 días.
- **Los intentos son `Interaction` con `form_submission_id`** (no tabla aparte): `LeadConversionService` los reasigna al cliente al convertir y aparecen en su ficha como contacto. `user_id` = quien lo registró (o el usuario con sesión).
- **Abrir "Responder por WhatsApp" = un intento**, salvo que ya haya uno de WhatsApp en los últimos 15 min (doble clic). No se registra en leads cerrados (lost/won).
- **Cerrar como perdido siempre deja motivo** (`lost_reason`) y quita el seguimiento. Reabrir (cambiar a otro estado) borra el motivo.
- **"Lo que pidió" nunca muestra técnicos** (ip, user_agent, utm, `ai_*`, `eb_*`, `*_id`, `broker_verification*`): van en "Detalles técnicos". Correos `@example.com`/`sin-correo` cuentan como "no dejó".
- Duplicados por correo exacto o **últimos 10 dígitos** del teléfono (formatos distintos +52/espacios).

## Cómo probar
`php artisan test --filter="LeadSeguimientoTest|LeadContactAndReservationTest"`. Visual: abrir un lead, "Responder por WhatsApp" → Historial muestra el intento y "Próximo: Seguimiento · mañana"; "Llamé, no contestó" ×3 → sugerencia; "Contestó" → contador a 0.

## Pendientes (plan acordado con Alejandro)
- **Fase 3:** la lista como bandeja de trabajo (Por contactar / Seguimiento hoy-vencido / Sin respuesta / Con visita / Convertidos / Perdidos; columnas qué quiere, origen, último intento, próximo, estado, responsable; filtros por origen/tipo legibles; sin "Eliminar" por fila).
- **Fase 4:** "Asignado a" en el lead (campo `assigned_to` ya existe), temperatura unificada con Clientes (Tibio), notas con historial, revisar el alta manual.
- Secuencia de correos para leads que no contestan (la sugerencia hoy solo apunta al botón de correo de la respuesta IA).
