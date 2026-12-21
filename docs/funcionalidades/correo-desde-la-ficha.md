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
