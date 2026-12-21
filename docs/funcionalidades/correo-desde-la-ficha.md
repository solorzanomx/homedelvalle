# Correo desde la ficha del cliente (2026-12-20)

**Qué resuelve.** Alejandro: «en el cliente los correos se leen con códigos raros. Necesito poder escribir desde el cliente para poder responder y que me avise cuando llegan correos». El asunto llegaba codificado (`=?Windows-1252?Q?Re:_Tu_opini=F3n…?=`) y se guardaba así; del cuerpo quedaban 500 caracteres con todo el historial citado; no había cómo escribir ni aviso.

## Lo que hace
- **Legible** (`CorreoTexto`): decodifica los «encoded-words» MIME (solo esos pedazos; lo demás intacto) y limpia el cuerpo (texto o HTML → texto, sin la cita «El … escribió:», líneas «>» ni «Enviado desde mi iPhone»). Se guarda completo (hasta 20k). La migración `2026_12_20_210000` tradujo lo ya guardado.
- **Pestaña «✉️ Correo»** en la ficha del cliente (`clients/_correo`): cada correo recibido y enviado, completo al abrirlo, con su estado (nuevo sin contestar, contestado, abierto, detenido); **✏️ Escribir un correo** y **↩ Responder** (asunto «Re: …», el mensaje anterior citado). El contador de la pestaña se pone rojo con los que faltan por contestar. Las ligas del historial y de la campanita (`#correo`) abren la pestaña.
- **Enviar** (`CorreoCliente::enviar`): EmailService + `ModoPrueba::manual`, firma con nombre/cargo/teléfono del asesor, queda como Message saliente con autor + nota en el historial; marca el recibido como contestado. Bloqueos claros: sin correo, **envíos en pausa** (bloquea también lo manual) o modo prueba.
- **Las respuestas llegan al buzón revisado**: si el remitente es distinto del buzón IMAP, todo correo sale con Reply-To a ese buzón (`EmailService::responderA`).
- **Aviso al llegar**: campanita del CRM (`Notification` tipo `correo_recibido`) + celular (aviso «correos») al responsable.
- **Leads también**: un lead (sin convertir) que contesta por correo queda «Contestó» en su seguimiento (`recordLeadReply`) con aviso.

## Mapa de archivos
`app/Support/CorreoTexto.php`, `app/Support/CorreoCliente.php`, `app/Http/Controllers/ClienteCorreoController.php` (ruta `clients.correo.store`), `resources/views/clients/_correo.blade.php`, `resources/views/emails/correo-asesor.blade.php`, `EmailReplyChecker` (leer, recordReply, recordLeadReply, avisar), `EmailInboxProcessor` (leads), `EmailService::responderA`, `clients/show` (pestaña), `AvisosPush::TIPOS['correos']`. Prueba `tests/Feature/CorreoDesdeLaFichaTest.php`.

## INVARIANTES
- Nunca mostrar un asunto o cuerpo de correo sin pasar por `CorreoTexto`.
- Escribir desde la ficha es envío manual: respeta modo prueba y pausa por cliente (todo por `EmailService`).
- Además: la tarjeta de llamadas de la ficha del cliente quedó siempre visible (estaba dentro del bloque de recordatorios, que se oculta si no hay).
- Los correos automáticos se guardan como HTML completo: la pestaña los muestra como texto (`CorreoTexto::paraLeer`, quita head/title/style y etiquetas). Los recibidos antes de este cambio quedaron cortados en 500 caracteres (así se guardaban); los nuevos se guardan completos.
- Llamadas y Recordatorios van en la columna derecha de la ficha del cliente (arriba ocupaban todo el ancho).

## ✨ Redactar con IA + 📎 adjuntar Presentación / Opinión de valor (2026-12-20)
Alejandro: «responder con sugerencia de la IA que lea todo lo que ha pasado… y que de ahí pueda enviar la presentación».
- **✨ Redactar con IA** (`CorreoIA`, agente `clientes.correo`, Sonnet 5.5): lee el correo que contesta (completo) y los anteriores, notas iniciales, notas internas, la captación y su etapa, si ya se mandó la Presentación, la opinión de valor (precio, autorizado, entregada) y el historial; contesta punto por punto, en primera persona del asesor, menciona los adjuntos. Caja opcional «qué quieres decirle», «Otra versión» y «Más corto». Solo llena el borrador.
- **INVARIANTES de la IA**: nunca cita ni revela notas internas (p. ej. «su precio está alto»); el precio se habla en llamada/visita salvo que él lo pregunte; respeta un contrato vigente con otra inmobiliaria; nunca promete la venta; `EstiloMensajes` (una corrección si se cuela una frase prohibida).
- **📎 Adjuntar** (`CorreoCliente::adjuntables`): Presentación (PDF vigente + `PresentationSend` con liga rastreable «Ver la presentación en línea») y Opinión de valor finalizada/entregada (PDF; `EntregaOpinionValor::registrarEnvio`). Si el correo no sale, el `PresentationSend` se borra.
- **Paso «Enviar Presentación» de la captación** se marca solo (`PresentationGeneratorService::marcarPasoEnviada`), también al mandarla por correo o WhatsApp desde la captación (antes había que marcarlo a mano).

## Borrador y vista previa de adjuntos (2026-12-20)
Caso real: al pulsar «▶ Reanudar envíos» la página se recargó y se perdió el correo que se estaba escribiendo.
- **Borrador** (`correo_borradores`, uno por cliente; tabla aparte de `messages` para que un borrador nunca cuente como envío ni como contacto): se guarda al momento en el navegador (`localStorage`) y en el servidor a los 3 s de dejar de escribir; botón «💾 Guardar borrador», «Descartar». Al abrir la ficha se recupera (lo del navegador si es más nuevo). Antes de enviar cualquier otro formulario de la página se guarda. Al enviar con éxito se borra.
- **👁 Ver** junto a cada adjunto: abre el mismo PDF que se adjunta (Presentación vigente vía `admin.captaciones.presentation.pdf`, Opinión de valor vía `admin.valuations.pdf`).
- **Contestado aunque no se use «Responder»** (caso real: se escribió un correo nuevo con el mismo asunto y el suyo quedó «sin contestar»): al mandar un correo nuevo, los recibidos de los últimos 30 días sin contestar se marcan contestados; y cada recibido tiene **✓ Ya lo contesté** (por otro correo, WhatsApp o en persona). Al enviar, el borrador del navegador se limpia en ese momento.
