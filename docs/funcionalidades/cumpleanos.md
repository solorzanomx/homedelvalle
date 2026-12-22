# 🎂 Cumpleaños: felicitación a todas las personas del sistema

**Qué resuelve (2026-12-22).** Alejandro: «que todas las personas registradas reciban un correo de felicitación el día de
su cumpleaños… un detalle más de presencia de marca». Antes solo clientes, brokers y contactos de proveedores tenían
fecha, los leads y comisionistas no tenían dónde guardarla, y con el modo prueba el correo no salía pero se registraba
como enviado del año.

## Cómo funciona
- `app:send-birthday-greetings` diario a las 9:00 con la plantilla `feliz-cumpleanos` (Correo → Plantillas): clientes,
  **leads que aún no son cliente**, brokers activos, **comisionistas** activos y contactos de proveedores.
- **Una sola felicitación por persona** (mismo correo en dos registros), nunca a quien se dio de baja o rebotó
  (`contact_consents`), ni a leads con número equivocado, repetidos o brokers.
- **Modo prueba:** si el candado lo detendría, no se registra en `birthday_email_logs` (sale el día que corresponda cuando
  se activen los envíos).
- **De dónde sale la fecha:** solo día y mes (año 2000 cuando no se sabe):
  - Lead: ✏️ Corregir nombre, WhatsApp o correo → 🎂 día y mes. Pasa al cliente al convertir (sin pisar).
  - Cliente: su ficha, el Portal (expediente) y, si falta, **del CURP** (`Cumpleanos::deCurp`, al guardar y backfill).
  - Broker: cuestionario (obligatorio). Comisionista: alta/edición. Contacto de proveedor: su ficha.

## Mapa
`app/Support/Cumpleanos.php` · `SendBirthdayGreetings` · `Client::booted` · `FormSubmissionController::contacto` ·
`LeadConversionService::resolveOrCreateClient` · `ReferrerController` + `referrers/create|edit` · migración
`2026_12_22_120000_cumpleanos_para_todos` · `tests/Feature/CumpleanosTest.php`

## INVARIANTES
- Nunca más de una felicitación por correo al día ni por registro al año.
- Lo detenido por el modo prueba no se registra como enviado.
- El cumpleaños del lead nunca pisa el que ya tiene el cliente.
