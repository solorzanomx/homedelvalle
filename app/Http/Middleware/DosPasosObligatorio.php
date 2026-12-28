<?php

namespace App\Http\Middleware;

use App\Support\Seguridad\DosPasos;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Un admin sin verificación en dos pasos solo puede configurarla (o salir): el resto del CRM lo manda a la pantalla
 * de configuración. Va en los grupos del CRM (auth + viewer), después de saber quién es (2026-12-28).
 */
class DosPasosObligatorio
{
    public const PERMITIDAS = ['seguridad.dos-pasos', 'seguridad.dos-pasos.confirmar', 'seguridad.dos-pasos.correo', 'seguridad.dos-pasos.correo.confirmar', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $u = $request->user();
        if ($u && DosPasos::obligatoria($u) && ! DosPasos::activa($u)
            && ! in_array($request->route()?->getName(), self::PERMITIDAS, true)
            && config('auth.dos_pasos_obligatoria', true)) {
            if ($request->expectsJson() || $request->header('X-Livewire')) {
                abort(403, 'Configura la verificación en dos pasos para seguir.');
            }

            return redirect()->route('seguridad.dos-pasos');
        }

        return $next($request);
    }
}
