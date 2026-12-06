<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Redirige accesos al portal legacy (homedelvalle.mx/portal/*)
 * al subdominio dedicado (miportal.homedelvalle.mx/*).
 *
 * Sólo activo en producción. En local dev se omite para no romper tests.
 */
class PortalRedirectLegacy
{
    public function handle(Request $request, Closure $next): Response
    {
        // Solo redirigir si es el dominio principal (no el subdominio)
        $host = $request->getHost();

        // 2026-12-06: solo /portal y /portal/... — antes cualquier ruta que EMPEZARA con "/portal" se iba:
        // la página de la colonia /portales mandaba a miportal.homedelvalle.mx/es (404) desde abril.
        $ruta = $request->getPathInfo();
        if ($host === 'homedelvalle.mx' && ($ruta === '/portal' || str_starts_with($ruta, '/portal/'))) {
            $path = ltrim(substr($ruta, strlen('/portal')), '/');
            $path = $path ?: 'inicio';

            $query = $request->getQueryString() ? '?' . $request->getQueryString() : '';

            return redirect()->to(
                "https://miportal.homedelvalle.mx/{$path}{$query}",
                301
            );
        }

        return $next($request);
    }
}
