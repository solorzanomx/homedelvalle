# Seguridad: revisión automática y pantalla 🛡 Seguridad (2026-12-28)

Capa 4 del plan de seguridad (dependencias → accesos → **archivos del servidor contra Git + salud** → Cloudflare →
respaldos). Ver también `seguridad-dependencias.md` y `seguridad-accesos.md`.

## Qué resuelve
Detectar una intrusión o un descuido sin que nadie tenga que entrar al servidor. Cada hora (`seguridad:revisar`, minuto 17)
revisa y guarda el resultado; avisa al celular y por correo a los admins **solo lo grave nuevo** (no repite cada hora).

| Chequeo | Qué mira | Rojo si… |
|---|---|---|
| Archivos del servidor | `git status --porcelain --untracked-files=all` (`core.fileMode=false`; sin `storage/`, `bootstrap/cache/` ni `.well-known/acme-challenge/`: `esDeOperacion`) | cambio o archivo nuevo en `app/`, `routes/`, `config/`, `bootstrap/`, `public/` o un script |
| Carpetas de subidas y documentos | todo `storage/app` (public se sirve por `/storage`; private son los documentos) | cualquier script (`.php`, `.phtml`, `foto.php.jpg`…) o `.htaccess` |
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

- **Livewire** se publica solo en cada `composer install` (`post-autoload-dump` en composer.json) y `public/vendor/livewire`
  está en `.gitignore`. Antes alguien lo publicó a mano en el servidor y quedó una copia vieja tras subir a Livewire 4.4.

## Primera revisión en el servidor (2026-12-28)
53 archivos distintos a Git, ninguno con señal de intrusión: permisos de `.gitignore` en storage, retos de Let's Encrypt,
miniaturas, Livewire publicado a mano, 2 CSS de una compilación vieja en `public/build/assets` y 2 volcados
(`posts_body.json`, `posts_dump.json`) en la raíz. Ajustes: ignorar lo de operación y publicar Livewire en el deploy.

## Cómo probarlo
`php artisan test --filter=SeguridadRevisionTest`; `php artisan seguridad:revisar --sin-avisos` (en local los archivos sin
commit salen en rojo: es lo esperado).

## Pendientes
- Vigilar también `vendor/` (hoy no está en Git: un cambio ahí no se detecta). Opción: huellas de `vendor/` tras cada
  `composer install`.
- Respaldos: chequeo de antigüedad del último respaldo cuando estén fuera del servidor.
- Cloudflare (límite en /login, bloqueo de rutas de ataque).
