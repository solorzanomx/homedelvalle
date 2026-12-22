# Entregabilidad del correo (que no caiga en spam)

**2026-12-22.** Los correos del CRM (opinión de valor, Analiza tu predio, cuestionario de brokers, cumpleaños) llegaban a «No deseado».

## Qué resuelve
1. **DNS (lo hace Alejandro en Cloudflare, no está en el repo):** DMARC, SPF de la raíz con Google Workspace y DKIM de Google. Resend (CRM) ya firmaba DKIM con `resend._domainkey` y usa `send.` para el rebote: alineado con DMARC.
2. **Código:** todo correo que sí sale (después del candado del modo prueba) pasa por `App\Support\Entregabilidad::preparar`:
   - **texto plano** generado del HTML si no trae uno (ligas como «texto (url)»);
   - **List-Unsubscribe + List-Unsubscribe-Post** (baja de un clic, RFC 8058) en correos a UNA persona de fuera del equipo. Gmail muestra «Anular suscripción» en vez de que la persona pulse «Denunciar spam».
3. **Baja:** `/correo/baja/{t}` (token = correo cifrado con la APP_KEY). GET = página con botón (un GET nunca da de baja); POST = baja (Gmail lo manda sin CSRF, por eso `correo/baja/*` está exento). Registra `optout` de correo en `contact_consents`.

## Mapa
- `app/Support/Entregabilidad.php` · listener `MessageSending` en `AppServiceProvider`
- `app/Http/Controllers/CorreoBajaController.php` · `resources/views/correo/baja.blade.php` · rutas `correo.baja`/`correo.baja.confirmar`
- `bootstrap/app.php` (`validateCsrfTokens(except: ['correo/baja/*'])`)
- `tests/Feature/EntregabilidadTest.php`

## INVARIANTES
- `preparar` nunca impide un envío (try/catch + report).
- Solo se agrega después de `ModoPrueba::filtrarMensaje` (lo detenido no se toca).
- El token de baja nunca lleva el correo legible. Si cambia la APP_KEY, las ligas viejas dan 404 (aceptable).
- Los envíos de promoción/felicitación respetan `optout` (cumpleaños, cartera, interesados, nutrición). Un correo nuevo masivo DEBE revisar `ContactConsent::estado`.

## DNS recomendado (Cloudflare, solo DNS / nube gris)
- `TXT @` → `v=spf1 include:_spf.google.com ~all` (Resend no lo necesita: su SPF vive en `send.`). Quitar `include:websitewelcome.com`, `a` y `mx` si ya no se envía desde HostGator ni desde el servidor.
- `TXT _dmarc` → `v=DMARC1; p=none; rua=mailto:…; fo=1` 2–4 semanas, luego `p=quarantine`.
- DKIM de Google Workspace: Admin → Apps → Gmail → Autenticar correo → generar → `TXT google._domainkey` → «Iniciar autenticación».
- `default._domainkey` (HostGator viejo) se puede dejar.

## Cómo probarlo
Mandarse un correo del CRM a una cuenta de Gmail → ⋮ → «Mostrar original»: SPF, DKIM y DMARC en PASS, y «Anular suscripción» junto al remitente. mail-tester.com da la calificación completa.

## Pendientes
- BIMI (logo en la bandeja) después de `p=quarantine`: ver memoria del correo.
- Calentar: los masivos por tandas, empezando por quien sí ha contestado.
