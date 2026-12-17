# Leads: "qué quiere y qué sigue" + seguimiento de intentos (Fases 1 a 4)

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

### Fase 3: la lista como bandeja de trabajo (2026-11-28)
| Qué | Dónde |
|---|---|
| Píldoras **Por contactar** (nuevo, sin intento, abierto) · **Seguimiento hoy / vencido** (`next_follow_up_at` < mañana, ordenada por la más vencida) · **Sin respuesta** (`unanswered_attempts` > 0) · **Con visita** · **Convertidos** · **Perdidos**, con conteo (en rojo si hay por contactar/hoy). Reemplazan los 10 contadores por tipo | `LeadResumen::BANDEJAS/aplicarBandeja`, `Livewire\Admin\FormSubmissionsTable` |
| Filtro **Origen** (blog, sitio, portales, cartas, manual) por rutas JSON `payload->origen` / `payload->alta_manual` (no LIKE: en MySQL el JSON se guarda con espacios) | `LeadResumen::aplicarOrigen` |
| Columnas: lead + **qué quiere** (+ 🔥 si caliente, CLIENTE, **+N duplicados**), **origen · llegó**, **último intento** ("2 sin respuesta · hace 4 días" / "Sin contactar"), **próximo** (rojo si vencido), estado (+ motivo si perdido), 💬 WhatsApp (cuenta como intento) y → Cliente. Fila clicable | `form-submissions-table.blade.php` |
| Datos de fila en lote: visitas de la página en 1 consulta, duplicados con `duplicadosDe()` (id/phone/email de todos, agrupado en PHP por últimos 10 dígitos) | `FormSubmissionsTable::render` |
| **Eliminar** ya no está en cada fila: queda en la ficha (con confirmación que sugiere cerrar como Perdido) y en la selección múltiple | `show.blade.php`, tabla |
| Nombres legibles de todos los tipos (`arrendatario` → Busca rentar, etc.) | `FormSubmission::getFormTypeLabel` |

### Fase 4: responsable, temperatura, notas y alta manual (2026-11-29)
| Qué | Dónde |
|---|---|
| **Responsable** (`assigned_to`, ya existía sin UI): se elige en la ficha (Estado del lead), filtro en la lista (Mis leads / Sin asignar / persona), nombre en cada fila, y **pasa al cliente** al convertir (`assigned_user_id`) | `FormSubmissionController::asignar`, `FormSubmissionsTable::filtrarResponsable`, `LeadConversionService` |
| **Temperatura** editable en la ficha con las palabras de Clientes (Caliente/Tibio/Frío). **Bug previo:** al convertir se copiaba `warm` y Clientes (caliente/tibio/frio) no la mostraba → `LeadSeguimiento::temperaturaCliente` + migración que corrige los clientes ya convertidos | `LeadSeguimiento::TEMPERATURAS`, `2026_11_29_120000_normalizar_temperatura_clientes.php` |
| **Notas con historial**: "Agregar nota" → `Interaction` tipo note (fecha y autor) en el Historial + se agrega con fecha al texto `notes` que lee la IA. El texto completo sigue editable (plegado) | `LeadSeguimiento::nota`, ruta `form-submissions.nota`, tarjeta Notas |
| **Alta manual** rehecha: *Qué quiere* y *Cómo llegó* por separado (si llegó por portal, el form_type es el portal y se muestra el aviso), **correo opcional** (teléfono o correo), colonia y mensaje, responsable (yo por default), casilla "parece asesor" (en vez de escribir LEAD_BROKER), la nota inicial va al Historial; interest_types/client_type salen de "qué quiere" | `FormSubmissionController::store`, `ALTA_QUIERE`, `ALTA_CANAL`, `create.blade.php` |

### Mensaje de WhatsApp por toque (2026-11-29)
`App\Support\LeadWhatsAppMessage::build($lead, $asesor)` arma un texto **distinto según el toque** (`toque()` = intentos sin respuesta + 1): día 0 primer contacto (o la respuesta IA si existe), día 3 otro ángulo (la propiedad concreta, 3 opciones, opinión de valor o revisión del predio), día 7 "¿sigues buscando o pauso tu búsqueda?", día 14 cierre amable; si ya contestó, seguimiento normal. Firmado "soy {nombre del asesor}, de Home del Valle", siempre de "tú", nunca pesos en predios. La ficha muestra qué toque sigue y el texto (plegado). `whatsappRedirect` arma el mensaje **antes** de registrar el intento y agrega el 52 a números de 10 dígitos.

## INVARIANTES
- **Cadencia = procedimiento oficial del Manual** (`seguimiento-de-leads`): toques día 0 → 3 → 7, y el día 14 se decide (`PLAZOS` = +3, +4, +7). Al 3.er intento sin respuesta se sugiere correo (si dejó uno real) o cerrar "No responde"; al 4.º ya no se programa. Si cambias uno, cambia el otro (2026-11-29; antes era 1 → 3 → 7). **"Contestó" reinicia el contador** y programa +2 días.
- **Los intentos son `Interaction` con `form_submission_id`** (no tabla aparte): `LeadConversionService` los reasigna al cliente al convertir y aparecen en su ficha como contacto. `user_id` = quien lo registró (o el usuario con sesión).
- **Abrir "Responder por WhatsApp" = un intento**, salvo que ya haya uno de WhatsApp en los últimos 15 min (doble clic). No se registra en leads cerrados (lost/won).
- **Cerrar como perdido siempre deja motivo** (`lost_reason`) y quita el seguimiento. Reabrir (cambiar a otro estado) borra el motivo.
- **"Lo que pidió" nunca muestra técnicos** (ip, user_agent, utm, `ai_*`, `eb_*`, `*_id`, `broker_verification*`): van en "Detalles técnicos". Correos `@example.com`/`sin-correo` cuentan como "no dejó".
- **El mensaje se arma ANTES de registrar el intento** en `whatsappRedirect` (si no, saldría el del toque siguiente). Los textos siguen el procedimiento oficial; si cambias la cadencia, revisa `LeadWhatsAppMessage`.
- **Bandejas = mismos criterios que LeadSeguimiento.** "Abierto" = no lost/won y sin cliente. Si cambias cuándo se programa un seguimiento, revisa `aplicarBandeja`.
- **La lista no consulta por fila** (polling cada 10 s): todo lo de la fila sale en lote; `landingPost` va con `with()`.
- **Una nota interna NO es "último contacto"** (note sin outcome / cierre se excluyen): si contara, un lead olvidado se vería "contactado hoy".
- **Temperatura: lead hot/warm/cold ↔ cliente caliente/tibio/frio.** Todo paso de lead a cliente usa `temperaturaCliente()`.
- Duplicados por correo exacto o **últimos 10 dígitos** del teléfono (formatos distintos +52/espacios).

## Cómo probar
`php artisan test --filter="LeadSeguimientoTest|LeadContactAndReservationTest"`. Visual: abrir un lead, "Responder por WhatsApp" → Historial muestra el intento y "Próximo: Seguimiento · mañana"; "Llamé, no contestó" ×3 → sugerencia; "Contestó" → contador a 0.

## Pendientes (plan acordado con Alejandro)
- Secuencia de correos para leads que no contestan (la sugerencia hoy solo apunta al botón de correo de la respuesta IA).

## Reparto automático (2026-12-09)
Pedido de Alejandro: «yo seré el encargado de conseguir los predios y Ana Laura de las ventas y rentas».
- **`App\Support\RepartoLeads`**, que corre en `LeadEntrante::llego` antes de `LeadDuplicado`:
  - **Preguntas por un inmueble publicado** (`form_type` `inmuebles24`, que incluye los portales que llegan por correo, `easybroker` y, desde 2026-12-09, `interes_inmueble`: la ficha de un inmueble del sitio) → `site_settings.leads_portales_user_id`.
  - **Todo lo demás** que llega solo (formularios del sitio, blog, calculadoras, Analiza tu predio, cartas por QR) → `leads_sitio_user_id`.
- **Se elige** en Leads → **🔀 Reparto automático** (solo admins). La casilla «Asignar también los N leads abiertos sin responsable» reparte los que ya estaban sin dueño.
- **INVARIANTES:**
  - Nunca pisa un `assigned_to` que ya traiga el lead: las altas manuales y la app conservan a quien las crea.
  - Solo asigna a usuarios de `User::asignables()`: activos y del equipo. Si el elegido se da de baja, el lead queda sin asignar.
  - Si la persona vuelve a escribir, el lead principal conserva su responsable (`LeadDuplicado`).
- **Al instalar,** la migración busca por nombre «Alejandro» (sitio) y «Ana Laura» (portales) entre el equipo. Si no los encuentra, quedan vacíos para elegirlos en la pantalla.
- Test: `tests/Feature/RepartoLeadsTest.php`.

## Sin WhatsApp → bandeja «📞 Por llamar» (2026-12-14)
Alejandro: «algunos dejan solo el teléfono y no está en WhatsApp; un botón para mandarlos a algún lugar, juntarlos y que
alguien llame y vea si su número era falso».
- Resultado `sin_whatsapp` en `LeadSeguimiento::RESULTADOS` («🚫 No tiene WhatsApp» en la ficha del CRM y en la app):
  marca `form_submissions.sin_whatsapp_at` y pone el seguimiento para HOY; no cuenta como intento sin respuesta ni cierra.
- Bandeja `por_llamar` en `LeadResumen::BANDEJAS`/`aplicarBandeja` (abiertos, con `sin_whatsapp_at`, sin `responded_at`).
- `App\Support\SinWhatsApp`: `pendiente()`, `sms()` (liga `sms:+52…?&body=` con el estilo de `EstiloMensajes` y el número
  del asesor). Ficha CRM y app: aviso con 📞 Llamar / 📩 SMS / «Sí tiene WhatsApp» (`form-submissions.tiene-whatsapp`).
  App: con la marca, «☎️ Número falso o equivocado» en «¿Qué pasó?»; acción del día «No tiene WhatsApp: llámale».
- Sale de la bandeja al contestar (`responded_at`) o al cerrarse (número equivocado, no le interesa). Test:
  `LeadSeguimientoTest::test_sin_whatsapp_va_a_por_llamar`.

## Leads del blog: presentación tranquila (2026-12-16)
Alejandro: «en los leads de temas de blog, tanto atrasados como no atrasados, me gustaría una respuesta de este tipo, o como
presentación, algo tranquilo para iniciar una conversación» (modelo: calculadora de sucesión → «Hace unos días nos compartiste
tus datos… Quería retomar el contacto y ponerme a tus órdenes… ¿Sigues considerando realizar algún trámite…?»).
- `App\Support\PresentacionBlog`: `aplica` (origen `blog_calculadora_sucesion|blog_cta|blog_quick_form|blog_whatsapp`, `source_page`
  `/blog/…` o `landing_post_id`; nunca cartas), `mensaje` (saludo + presentación de `EstiloMensajes`, **cuándo** —Hoy/Ayer/Hace unos
  días/un par de semanas/unas semanas/un tiempo—, **cómo** —calculadora, artículo «título sin año» o WhatsApp—, apoyo y pregunta por
  tema/cluster; <3 días sin «retomar» y «¿Estás…?»), `fresca` (si el texto guardado salió de aquí, se rearma hoy).
- **Dónde manda:** toque 1 de `LeadWhatsAppMessage::build` (antes que `ai_respuesta` y `RutaHerencia`, salvo que el asesor haya
  guardado otra respuesta), `AILeadClassifierService::suggestReply` primer mensaje sin ajuste (sin llamar a la IA; con «Otra versión /
  Más corto» la IA la usa como modelo), y lo que se muestra/manda guardado (ficha del lead, correo, app `leadResponder`) pasa por `fresca`.
- **Atrasados con respuesta vieja de la IA:** `php artisan leads:presentacion-blog --dry-run` (sin intentos ni respuesta; guarda la
  anterior en `payload.ai_respuesta_anterior`).
- INVARIANTES: termina con la pregunta; sin fórmulas de `EstiloMensajes::PROHIBIDAS`; a herencias nunca se les habla de vender; sin
  cifras. Prueba: `PresentacionBlogTest`.

## 📥 Pegar lo que contestó → la IA anota y sugiere la respuesta (2026-12-16)
Alejandro: «ir pegando las respuestas del WhatsApp, y llenando con lo que conteste en la ruta; al guardar, poder generar la
siguiente respuesta con IA».
- Tarjeta **💬 Conversación por WhatsApp** (`admin/form-submissions/_conversacion`) en la ficha del lead y en la app (`movil/lead`):
  caja para pegar + «Guardar y sugerir respuesta» → `admin.form-submissions.conversacion` (`ConversacionLeadController`, throttle 20/min).
- `App\Support\ConversacionLead::registrar`: (1) `LeadSeguimiento::registrar('contesto', '💬 «texto»')` → queda «Contestó», cadencia
  reiniciada; (2) `extraer` con **Haiku** (`ai.anthropic.vision_model`, `_service = leads.conversacion`): en herencias llena la ruta
  (`RutaHerencia::DATOS` + intención, solo valores válidos), en los demás `colonia/presupuesto/para_cuando/recamaras/tipo_inmueble/nombre`
  en `payload`; **solo lo vacío** y deja nota «La IA anotó…»; (3) `suggestReply` con la **conversación completa** (`textoParaIA`) →
  `payload.ai_respuesta` + `ai_respuesta_tras_respuesta`.
- `sugerenciaVigente`: esa respuesta manda en `LeadWhatsAppMessage::build` (rama «ya contestó») mientras no le volvamos a escribir sin
  respuesta; la tarjeta de la ruta no muestra otro mensaje distinto. «🔄 Otra versión» la reescribe.
- **Lo que mandamos queda con su texto:** `whatsappRedirect` (CRM) y `abrirWhatsApp` (app) registran «Le escribí por WhatsApp — «…»»;
  `mensajes()` arma la conversación con eso (los intentos viejos sin texto no cuentan).
- INVARIANTES: la IA nunca envía nada; nunca pisa un dato ya anotado; lo pegado lo lee la IA (se avisa en la tarjeta).
  Prueba: `ConversacionLeadTest` (y el caso real de Israel probado con la IA: anotó 5 herederos, cónyuge, discapacidad, +10 años).

## La caja verde = lo que manda el botón (2026-12-16)
Caso real: la ficha mostraba el primer mensaje de la IA («¿te queda el martes 15…?» el miércoles 16) aunque el lead iba en el toque
3 y el botón verde mandaba otro texto; «Le escribí (mi cel)» no dejaba claro qué hacer si no contestan.
- La caja «💬 Respuesta sugerida» muestra `LeadWhatsAppMessage::build()` con su `etiquetaToque` (lo que de verdad sale). En los
  toques 2–4 sin nutrición no hay «Regenerar» (sería un primer mensaje).
- `LeadWhatsAppMessage::horariosVencidos()`: si el mensaje propone «día N» que ya pasó, la ficha avisa y `whatsappRedirect` (CRM) y
  `abrirWhatsApp` (app) no lo mandan; se pide Regenerar / Otra versión.
- Botón «💬 Le escribí desde mi celular» (solo si se escribió fuera del CRM) + aclaración: no se marca «no contestó»; cada mensaje
  es un intento sin respuesta y el siguiente toque sale en «Seguimiento hoy». Al registrar un intento: «Intento N de 3 sin
  respuesta · siguiente toque: …» (o «decide si cerrarlo o mandarlo a nutrición» en el 3.º). Prueba: `LeadToqueVisibleTest`.

## «No le interesa» en dos: no le gustó ESTE inmueble / ya no busca (2026-12-16)
Caso real: un comprador rechazó un departamento pero había aceptado recibir opciones; «No le interesa» lo cerraba y lo sacaba de
«Enviar a interesados». Regla de Alejandro: **el estado del lead dice qué pasa con la persona, no con un inmueble.**
- `✋ No le interesa…` (parcial `admin/form-submissions/_rechazo`, ficha y app) abre dos caminos:
  - **👎 No le gustó un inmueble, pero sigue buscando** → `admin.form-submissions.rechazo` (`RechazoInmuebleController`) →
    `RechazosInmueble::registrar`: fila en `inmueble_rechazos` (inmueble —el que consultó o los que le mandamos, `opciones()`— o
    texto libre, precio y colonia del momento, motivo de `InmuebleRechazo::MOTIVOS`, nota); cuenta como **Contestó** (no se cierra) y queda **sin seguimiento** (`next_follow_up_at` null). Alejandro: «no tenemos tantos
    inmuebles; dar seguimiento a leads a los que no tenemos nada que ofrecer no es bueno… nutrición por mail, no por WhatsApp»:
    con correo → nutrición **solo por correo** (`payload.nutricion_solo_correo`: `LeadNutricion::tocar` nunca crea tarea de
    WhatsApp; si no sale el correo, reintenta el mes siguiente); sin correo → solo espera. **Lo reactiva el inventario**:
    `InteresadosService::registrarClic` → caliente, seguimiento hoy, sale de la nutrición, tarea «llámale hoy»; el WhatsApp de ese
    seguimiento habla de ESE inmueble con 2 horarios (`LeadWhatsAppMessage::porClic`, clic de los últimos 14 días).
  - **🚪 Ya no busca nada** → `no_interesa` (ahora «Ya no busca (no le interesa)»): se cierra y deja de recibir aunque haya
    aceptado la cartera.
- `RechazosInmueble::motivoParaNoOfrecer`: ese inmueble nunca; «caro» → nada ≥ 97 % de ese precio; «zona» → nada en esa colonia.
  Lo aplican `InteresadosService::candidatos` (excluido con motivo) e `inmueblesPara` (`rechazado`: el Portal del comprador y
  las opciones tras una oferta no aceptada no lo muestran).
- `MOTIVOS_FUERA` (y la cartera) suman `ya_lo_resolvio`: quien ya compró/rentó con otro deja de recibir.
- Ficha del inmueble: **👎 Lo descartaron N interesados** por motivo (`properties/_rechazos`), con aviso si 2+ fueron por precio
  (argumento para revisar el precio con el dueño). Prueba: `RechazosInmuebleTest` y el caso en `EnviarAInteresadosTest`.

## Correos con clic (2026-12-17)
Caso real: Resend marcaba «clicked» el «Tu análisis de predio» y el historial del lead seguía en «Enviado» (la etiqueta no
contemplaba el clic y el píxel de apertura suele bloquearse). Ahora: `LeadResumen` → «Abrió y dio clic»; `Message::markClicked`
también pone `opened_at`; `markOpened` no baja un «clicked»; `HandleResendWebhook::handleClicked` en el PRIMER clic de un lead →
caliente + nota «🖱 Abrió el correo… y dio clic». Requisitos para que llegue: el correo sale por la API de Resend (guarda
`external_id`) y el webhook está dado de alta en Resend (`/resend/webhook`, `RESEND_WEBHOOK_SECRET`). Prueba: `CorreoClicTest`.

## Leads sin nombre se distinguen (2026-12-17)
Caso real: dos «Lead del blog» de la calculadora de sucesión parecían la misma persona; eran de Guadalajara y de la CDMX.
`LeadResumen::nombreLista`: el nombre real o «Sin nombre · 33…0951 · Jalisco» (primeros 2 y últimos 4 dígitos + estado por la
lada). Se usa en la lista de Leads, el título de la ficha y la app (Hoy, Leads, buscador, título). Prueba: `NombreListaTest`.
