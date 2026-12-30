<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    // Laravel activa auto-discovery de eventos por defecto (escanea
    // app/Listeners por convención de nombre), duplicado con nuestro
    // App\Providers\EventServiceProvider explícito — cada listener nuevo
    // se registraba dos veces y disparaba dos veces (bug real ya presente:
    // SendAcuseMail traía un guard de Cache para tapar justo este síntoma).
    ->withEvents(discover: false)
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Portal del Cliente — miportal.homedelvalle.mx
            Route::domain('miportal.homedelvalle.mx')
                ->middleware('web')
                ->group(base_path('routes/portal.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // IP real del visitante detrás de Cloudflare (2026-12-15): solo los rangos oficiales (config/cloudflare.php)
        // pueden dictarla. Antes request()->ip() era la de Cloudflare: aceptaciones legales, límites por IP y antispam.
        $middleware->trustProxies(
            at: (require __DIR__ . '/../config/cloudflare.php')['proxies'],
            headers: \Illuminate\Http\Request::HEADER_X_FORWARDED_FOR | \Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO,
        );
        // 301 www.homedelvalle.mx → homedelvalle.mx (consolidación SEO);
        // va primero para cortar antes de cualquier otra lógica
        $middleware->prepend(\App\Http\Middleware\RedirectToCanonicalHost::class);
        // Middleware global para redirigir admin.homedelvalle.mx a /admin
        $middleware->append(\App\Http\Middleware\SubdomainRedirect::class);
        // Redirige homedelvalle.mx/portal/* → miportal.homedelvalle.mx/*
        $middleware->append(\App\Http\Middleware\PortalRedirectLegacy::class);
        // Slugs muertos del blog (301/410) y normalización de mayúsculas/barra final. Global (no en
        // 'web'): una URL con barra final NUNCA hace match con `blog/{slug}`, así que sin ruta
        // resuelta tampoco correría el grupo 'web' — necesita ir en el stack que sí ve TODO request.
        $middleware->append(\App\Http\Middleware\BlogUrlHealth::class);
        // Captura la página de entrada de la sesión (para atribución de
        // leads) — necesita sesión ya iniciada, por eso va en el grupo
        // 'web' y no en el stack global (que corre antes de StartSession).
        $middleware->web(append: [\App\Http\Middleware\CaptureLandingAttribution::class]);
        // CRM en admin.homedelvalle.mx, sitio público en el dominio principal
        // (va en el grupo web: necesita la ruta ya resuelta para saber si es CRM)
        $middleware->web(append: [\App\Http\Middleware\SeparateAdminHost::class]);
        // Quien usa el CRM queda marcado (cookie en todo el dominio, sin cifrar) para no contar sus aperturas como del cliente
        $middleware->web(append: [\App\Http\Middleware\MarcarEquipo::class]);
        $middleware->encryptCookies(except: [\App\Support\Equipo::COOKIE]);
        // Baja de un clic: Gmail/Yahoo hacen POST sin token CSRF (RFC 8058)
        $middleware->validateCsrfTokens(except: ['correo/baja/*']);

        $middleware->alias([
            'admin'        => \App\Http\Middleware\CheckAdminRole::class,
            'broker'       => \App\Http\Middleware\CheckBrokerRole::class,
            'editor'       => \App\Http\Middleware\CheckEditorRole::class,
            'viewer'       => \App\Http\Middleware\CheckViewerRole::class,
            'client'       => \App\Http\Middleware\CheckClientRole::class,
            'permission'   => \App\Http\Middleware\CheckPermission::class,
            'portal.legal' => \App\Http\Middleware\EnsurePortalLegalAcceptance::class,
            'dos_pasos'    => \App\Http\Middleware\DosPasosObligatorio::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Archivo más grande que post_max_size (2026-12-30: la escritura completa del aval, 48 MB, daba una página de error
        // y «no se subía»). Pasa antes de la sesión, así que el aviso va en la liga (?subida=grande) y lo muestra el layout.
        $exceptions->render(function (\Illuminate\Http\Exceptions\PostTooLargeException $e, \Illuminate\Http\Request $request) {
            $msg = 'El archivo pesa más de lo que acepta el sistema (10 MB). Sube solo las páginas clave.';
            $volver = $request->headers->get('referer');
            if ($request->expectsJson() || ! $volver || ! str_starts_with($volver, $request->getSchemeAndHttpHost())) {
                return response()->json(['message' => $msg], 413);
            }
            [$volver, $ancla] = array_pad(explode('#', $volver, 2), 2, null);
            $volver = rtrim(preg_replace('/([?&])subida=grande(&|$)/', '$1', $volver), '?&');

            return redirect($volver . (str_contains($volver, '?') ? '&' : '?') . 'subida=grande' . ($ancla ? '#' . $ancla : ''));
        });
    })->create();
