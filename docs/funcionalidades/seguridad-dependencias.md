# Seguridad: dependencias al día (2026-12-28)

## Qué resuelve
El 2026-12-28 `composer audit` marcaba 215 avisos de seguridad en 29 paquetes PHP (Laravel 13.6, Guzzle 7, PHPMailer 6,
CommonMark, PhpSpreadsheet, Symfony, Media Library 11.21…) y `npm audit` 12 en JavaScript (TinyMCE 8.3 del editor).
Se actualizó todo dentro de lo que el proyecto permite y quedó en **0 avisos PHP**. Es la capa 1 del plan de seguridad
(dependencias → archivos del servidor contra Git → accesos al CRM → Cloudflare → salud → respaldos).

## Qué cambió
- `composer.json`: `phpmailer/phpmailer` ^6.9 → **^7.4** (todas las 6.x tienen inyección de encabezados);
  `spatie/laravel-medialibrary` fijo en 11.21.2 → **^11.23.15** (lectura/borrado de archivos al subir).
- `composer update -W`: Laravel 13.49, Guzzle 8, PSR-7 3, Google API client 2.20 (ya no usa phpseclib), Livewire 4.4,
  PhpSpreadsheet 5.14, Browsershot 5.6, etc.
- TinyMCE 8.12 (npm) copiado tal cual a `public/vendor/tinymce/` (esa carpeta ES el paquete de npm; se sirve desde ahí).
- Puppeteer: queda con avisos que solo se quitan con la versión mayor 26 (son de la descarga de Chrome y proxies, no del
  render de nuestro HTML). El servidor usa su propio Puppeteer/Chrome (`config/browsershot.php`): actualizar aparte.

## INVARIANTES
- `vendor/` NO está en Git: **todo deploy que cambie `composer.lock` necesita `composer install --no-dev` en el
  servidor** (está en el comando de deploy de CLAUDE.md §3). Sin eso el servidor sigue con los paquetes viejos.
- Nunca poner `audit.block-insecure: false` ni ignorar avisos para que un `composer update` pase: subir la versión.
- `public/vendor/tinymce` se actualiza copiando `node_modules/tinymce` completo (`rsync -a --delete`), nunca a mano.
- `npm audit fix --omit=dev` borra las herramientas de desarrollo (vite): después correr `npm install` y `npm run build`.

## Cómo revisarlo
```
composer audit            # debe decir "No security vulnerability advisories found"
npm audit --omit=dev      # solo debe quedar la cadena de puppeteer
php -d memory_limit=2G vendor/bin/phpunit
```
Revisión: cada mes, o cuando GitHub avise.

## Pendientes
- Puppeteer 26 (local y servidor) probando los PDF de Browsershot (Opinión de Valor, guías, Panorama).
- Dependabot, revisión de archivos del servidor contra Git, verificación en dos pasos, pantalla 🛡 Seguridad.
