# Seguridad: verificación en dos pasos y alertas de acceso (2026-12-28)

Capa 3 del plan de seguridad (dependencias → **accesos al CRM** → archivos del servidor contra Git → Cloudflare → salud →
respaldos). Antecedente: incidente de julio 2026 (registro público abierto, ver memoria `project_homedelvalle_seguridad`).

## Qué resuelve
- La contraseña sola ya no abre el CRM: código de 6 dígitos en dispositivos nuevos, **por correo** (lo más sencillo, pedido
  por Alejandro para Ana Laura: `two_factor_metodo = correo`, vence en 10 min, «mandar otro») o **con app** TOTP
  (Google/Microsoft Authenticator, con códigos de respaldo). Dispositivo de confianza **90 días**.
  **Obligatoria para admins**, opcional para el resto del equipo, nunca para clientes del Portal.
- Cada intento de entrar queda en `accesos` (resultado, IP real vía Cloudflare, país `CF-IPCountry`, navegador, huella del
  dispositivo) y hay alertas al celular (`AvisosPush` tipo `seguridad`) y por correo a los admins.
- Dos huecos del Portal cerrados: su login no tenía límite de intentos y respondía distinto si la contraseña de alguien
  del equipo era correcta; su «restablecer contraseña» dejaba con sesión abierta a cuentas del equipo (se saltaba la
  verificación).

## Mapa de archivos
- `app/Support/Seguridad/Totp.php` — RFC 6238 sin paquete externo (test con los vectores del RFC), QR SVG con endroid.
- `app/Support/Seguridad/DosPasos.php` — activa/obligatoria, comprobar (app o respaldo, consume el código), 8 códigos de
  respaldo guardados como HMAC, dispositivo de confianza 30 días (cookie `hdv_2p_{id}` firmada con el secreto).
- `app/Support/Seguridad/Accesos.php` + `App\Models\Acceso` — registro, dispositivo nuevo (cookie `hdv_disp`), fallidos
  (5 por correo / 10 por IP en 15 min, una alerta por hora), `vigilarUsuario` (User::saved: nuevo admin, rol `user`,
  verificación quitada), `alertar`.
- `Auth\LoginController` — valida credenciales con `Auth::validate` SIN abrir sesión; si hay verificación pide el código
  (`/login/verificar`, sesión `dos_pasos` de 5 min, 5 errores y vuelve al login, `throttle:login-2p`).
- `DosPasosObligatorio` (alias `dos_pasos`) en los dos grupos del CRM; `config('auth.dos_pasos_obligatoria')` (las pruebas
  la apagan en `phpunit.xml`).
- `SeguridadController` + `resources/views/seguridad/*` — configurar / respaldos / cambiar de celular / quitar (no admins);
  `/admin/seguridad/accesos` (solo admins) con «Quitar» para quien perdió el celular. Menú → Seguridad; Mi perfil.
- `SeparateAdminHost::GUEST_CRM_ROUTES` incluye `login.dos-pasos*` (si no, el GET se iba al dominio público sin sesión).
- `Portal\AuthController::login/reset` + `routes/portal.php` (throttle).

## INVARIANTES
- Ningún camino abre sesión de alguien del equipo sin pasar por `LoginController::entrar` (el Portal ya no lo hace). Si
  agregas otro login, pásalo por `DosPasos`.
- El secreto y los respaldos van cifrados (`encrypted`) y ocultos (`$hidden`); los respaldos solo como HMAC.
- Un mismo código TOTP no sirve dos veces (`two_factor_ultimo_paso`). El código por correo solo vive en la sesión como HMAC;
  pedir otro invalida el anterior.
- La primera entrada de alguien después de instalar esto NO cuenta como dispositivo nuevo (no hay contra qué comparar).
- Las alertas por correo salen por `EmailService` a admins (equipo: el modo prueba las deja pasar). Nunca a clientes.
- `/register` sigue cerrado.

## Cómo probarlo
`php artisan test --filter=SeguridadAccesosTest` (9 pruebas). A mano: entrar como admin → configurar → salir → entrar
desde una ventana privada (pide código y llega la alerta de dispositivo nuevo).

## Pendientes
- Revisión diaria de archivos del servidor contra Git + pantalla 🛡 Seguridad con semáforo (capa 4).
- Reglas de Cloudflare (límite en `/login`, bloqueo de `/wp-admin`, `.env`).
- Hacerla obligatoria para todo el equipo cuando todos la tengan.
