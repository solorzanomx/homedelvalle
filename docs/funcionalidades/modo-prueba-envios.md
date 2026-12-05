# Modo prueba de envíos (correos a leads y clientes detenidos)

**Qué resuelve (2026-11-29):** Alejandro está probando todo el CRM y no quiere que a ningún lead ni cliente le llegue un correo (ni automático ni de un botón) hasta que él lo decida. Hay muchos caminos que mandan correo solos: acuses de formularios, automatizaciones/nutrición, recordatorios de blog, verificación de brokers, confirmaciones de visita, "Analiza tu predio", invitaciones al Portal…

## Cómo funciona
- Interruptor `site_settings.envios_externos_activos` (**default false = modo prueba encendido**). Se cambia en **Correo → Configuración** (solo admin), con confirmación.
- `App\Support\ModoPrueba::permitido($email)`: con modo prueba, solo pasa el **equipo** = usuario con rol de personal (`ROLES_EQUIPO`) o dirección `@homedelvalle.mx`.
- Candado en los **dos** caminos de correo:
  1. `EmailService::send()` (PHPMailer/Resend — NO pasa por eventos de Laravel) → devuelve `false`.
  2. Evento `MessageSending` (Mailables, notificaciones por mail) → `AppServiceProvider` devuelve `false` y Laravel cancela. Si un correo lleva equipo y externos, se detiene completo.
- Cada correo detenido va al log (`ModoPrueba: correo DETENIDO …`) y a una lista de los últimos 50 (caché, 30 días) visible en Correo → Configuración.
- Aviso 🧪 en todas las pantallas del CRM (solo personal, no en el Portal) mientras esté en modo prueba.
- **WhatsApp** no envía nada solo: `WhatsAppService` es mock y los botones abren wa.me en el teléfono del asesor.

## Mapa de archivos
| Archivo | Qué hace |
|---|---|
| `app/Support/ModoPrueba.php` | `activo()` (memo por petición, `olvidar()`), `permitido`, `esDelEquipo`, `filtrarMensaje`, `registrar`, `detenidos` |
| `app/Providers/AppServiceProvider.php` | listener de `MessageSending` |
| `app/Services/EmailService.php` | candado al inicio de `send()` |
| `Admin\EmailSettingsController::enviosExternos` + ruta `admin.email.envios-externos` | interruptor |
| `resources/views/admin/email/settings.blade.php` (`#modo-prueba`), `layouts/app-sidebar.blade.php` | tarjeta + aviso |
| `database/migrations/2026_11_29_110000_add_envios_externos_to_site_settings.php` | columna |
| `tests/Feature/ModoPruebaTest.php` | lo protege |

## Partido en dos (2026-12-04)
- Con el modo prueba prendido, los **envíos manuales uno a uno** (una persona toca un botón para UNA persona) sí salen si
  `site_settings.envios_manuales_activos` (default true; "Detener también los manuales" en Correo → Configuración).
  Se marcan con `ModoPrueba::manual(fn () => …)`: respuesta a un lead por correo (`FormSubmissionController::sendEmail`,
  `MovilController::leadEnviar`), aviso/confirmación y cuestionario de visitas (`resendConfirmation`, `sendFeedbackRequest`,
  `resendVisitConfirmation`, `sendVisitFeedbackRequest`, `MovilController::visitaEnviar`). Para mostrar el botón o
  "detenido" se usa `ModoPrueba::permitidoManual()`.
- **INVARIANTE:** nunca envolver en `manual()` un envío automático, programado o masivo (recordatorios, opinión
  automática, nutrición, Enviar a interesados, automatizaciones). Test `ModoPruebaManualTest`.
- Leads que solo dejaron correo (portales): la IA escribe para correo e invita a escribir por WhatsApp; el correo lleva
  el botón "Escríbeme por WhatsApp" (`FormSubmissionController::ligaWhatsAppAsesor`: wa.me al asesor con el mensaje del
  lead listo); su número se guarda en "Completar sus datos" (CRM, `contacto` con `phone`) o `movil.lead.telefono`.

## INVARIANTES
- **Un camino nuevo de correo debe pasar por `EmailService::send` o por el Mailer de Laravel.** Si alguien usa PHPMailer/SMTP/API directo en otro lado, se salta el candado.
- Al activar los envíos **no sale nada atrasado**: lo detenido no se reintenta (las automatizaciones lo dan por procesado/fallido). Es a propósito: evita una avalancha de correos viejos.
- Las automatizaciones siguen corriendo (crean sus registros) — solo no sale el correo. Los registros `Message` pueden quedar como fallidos.
- Sin la columna (antes del migrate) se comporta como antes (envía).

## Cómo probar
`php artisan test --filter=ModoPruebaTest`. En el CRM: Correo → Configuración muestra "Modo prueba"; mandar una respuesta por correo a un lead → no llega y aparece en "Correos detenidos recientes".
