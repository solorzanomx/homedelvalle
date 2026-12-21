<?php

namespace App\Http\Middleware;

use App\Support\Equipo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Quien usa el CRM queda marcado como equipo en todo el dominio (Equipo, 2026-12-21). */
class MarcarEquipo
{
    public function handle(Request $request, Closure $next): Response
    {
        $res = $next($request);
        $u = $request->user();
        if ($u && ! in_array($u->role, ['client', 'cliente'], true) && $request->cookie(Equipo::COOKIE) !== '1' && method_exists($res, 'withCookie')) {
            $res->withCookie(cookie(Equipo::COOKIE, '1', 60 * 24 * 365, '/', Equipo::dominio(), null, true, false, 'Lax'));
        }

        return $res;
    }
}
