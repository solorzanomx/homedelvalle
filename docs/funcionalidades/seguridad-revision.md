# Seguridad: revisión automática y pantalla 🛡 Seguridad (2026-12-28)

Capa 4 del plan de seguridad (dependencias → accesos → **archivos del servidor contra Git + salud** → Cloudflare →
respaldos). Ver también `seguridad-dependencias.md` y `seguridad-accesos.md`.

## Qué resuelve
Detectar una intrusión o un descuido sin que nadie tenga que entrar al servidor. Cada hora (`seguridad:revisar`, minuto 17)
revisa y guarda el resultado; avisa al celular y por correo a los admins **solo lo grave nuevo** (no repite cada hora).

| Chequeo | Qué mira | Rojo si… |
|---|---|---|
| Archivos del servidor | `git status --porcelain --untracked-files=all` | cambio o archivo nuevo en `app/`, `routes/`, `config/`, `bootstrap/`, `public/` o un script |
| Carpetas de subidas | `storage/app/public` (lo que sirve `/storage`) | cualquier script (`.php`, `.phtml`, `foto.php.jpg`…) o `.htaccess` |
| Dependencias | `composer.lock` contra la API de avisos de Packagist (cada 20 h) | aviso alto o crítico |
| Configuración | APP_DEBUG, APP_ENV, APP_KEY, `/register`, cookie segura | depuración prendida, registro abierto, sin llave |
| Archivos privados en internet | `/.env`, `/.git/config`, `laravel.log`, `composer.lock` en los 3 dominios | se pueden descargar |
| Certificado | días para vencer en los 3 dominios | < 7 días |
| Cuentas | rol `user`, admins sin verificación en dos pasos | existe un rol `user` |
| Intentos de entrar | fallidos en 24 h (`accesos`) | ≥ 50 |

## Mapa de archivos
- `App\Support\Seguridad\RevisionSeguridad` — los chequeos (funciones puras donde se puede: `archivos($porcelana)`,
  `subidas($carpetas)`, `afecta($ver, $rango)`).
- `App\Console\Commands\RevisarSeguridad` (`seguridad:revisar [--sin-red] [--sin-avisos]`) — guarda en
  `revisiones_seguridad` (90 días), `gravesNuevos()` compara con la anterior por chequeo+ruta+tipo+huella.
- `SeguridadController::panel/revisarAhora/aceptar/quitarAceptado` + `resources/views/seguridad/panel.blade.php`
  (`/admin/seguridad`, solo admins; menú → Seguridad). «Es nuestro» guarda ruta + sha256 en `seguridad_aceptados`:
  si el archivo cambia, vuelve a avisar.

## INVARIANTES
- **Solo lee.** Nunca borra, mueve ni «limpia» archivos: ante algo raro, una persona decide (y se conserva la evidencia).
- `git` corre con `-c safe.directory=<base_path>` (el usuario del cron puede no ser el dueño del repo). Si git falla, el
  chequeo queda «Sin dato», nunca «Bien».
- Lo aceptado se compara por huella: aceptar no es «ignorar para siempre».
- Las alertas pasan por `Accesos::alertar` (admins, push + correo del equipo).
- Lo que solo puede verse desde el servidor (expuestos, certificado) da «Sin dato» en local.

## Cómo probarlo
`php artisan test --filter=SeguridadRevisionTest`; `php artisan seguridad:revisar --sin-avisos` (en local los archivos sin
commit salen en rojo: es lo esperado).

## Pendientes
- Vigilar también `vendor/` (hoy no está en Git: un cambio ahí no se detecta). Opción: huellas de `vendor/` tras cada
  `composer install`.
- Respaldos: chequeo de antigüedad del último respaldo cuando estén fuera del servidor.
- Cloudflare (límite en /login, bloqueo de rutas de ataque).
