# Respuesta sugerida editable que aprende el estilo de cada asesor (2026-12-27)

## Qué resuelve
Alejandro: «que esa respuesta que se genera se pueda modificar al gusto y se guarde antes de apretar el botón de
WhatsApp para que se envíe ya modificada, y que esta modificación la vaya aprendiendo la IA para que cada vez sea más al
gusto». Antes, en el CRM de escritorio el mensaje solo se veía: se corregía dentro de WhatsApp y el CRM nunca se enteraba.

## Cómo funciona
1. **Editar antes de mandar** (ficha del lead → Contactar): el mensaje del toque actual está en un cuadro de texto.
   - «💬 Responder por WhatsApp» guarda la versión y abre WhatsApp con ella (cuenta como intento, igual que antes).
   - «💾 Guardar cambios sin mandar» la deja lista.
   - La versión editada vive en `payload.wa_editado` = {toque, texto, por, at}. `LeadWhatsAppMessage::build` la regresa
     mientras el lead siga en ese toque, así que también la usan el 💬 del tablero, de la lista y de la app.
   - Al avanzar de toque deja de aplicar, y regenerar con IA la borra.
   - `LeadWhatsAppMessage::propuesta()` es lo que propone el CRM sin la edición.
2. **Registrar la corrección**: `EstiloRespuestas::registrar()` guarda en `respuestas_corregidas` el par
   propuesta → final, solo si cambió algo más que espacios. Es una fila por lead y toque: volver a guardar la actualiza.
   - CRM: `FormSubmissionController::whatsappEditado`.
   - App: `MovilController::leadEnviar`, que ya permitía editar.
3. **Aprender**: `leads:aprender-estilo` (cada 30 min), agente `leads.estilo` (Sonnet 5.5, esfuerzo bajo).
   - Por persona, lee hasta 10 correcciones y saca máximo 3 reglas generales nuevas, sin datos de un caso.
   - Las guarda en `users.estilo_respuestas` (máximo 25 líneas, las más recientes).
4. **Usar**: `AILeadClassifierService::suggestReply` agrega `EstiloRespuestas::paraPrompt()` de quien firma el mensaje
   (el responsable del lead o quien lo genera): sus reglas más 2 mensajes reales suyos del mismo caso como ejemplo de
   tono y largo.
5. **🧠 Lo que la IA aprendió de ti** (`/admin/estilo-respuestas`, liga en Contactar): ver y editar las reglas y las
   últimas correcciones (tachado → cómo quedó). Los admins ven a cualquiera del equipo.

## INVARIANTES
- Las reglas del CRM (tú, `EstiloMensajes`, una pregunta al final, largo máximo, procedimiento por caso) mandan sobre el
  estilo aprendido. El prompt lo dice.
- Nunca se aprende de datos de un lead (nombres, horarios, precios): solo preferencias generales.
- Lo que manda el botón de WhatsApp es siempre lo que se ve en el cuadro de Contactar.
- Ningún request web llama a la IA para aprender: solo el comando programado.

## Cómo probar
`php artisan test --filter=EstiloRespuestasTest`.
