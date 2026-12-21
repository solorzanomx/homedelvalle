<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * ¿Quien abre la liga es alguien del equipo? (2026-12-21, docs/funcionalidades/secuencias-predio.md). Lead 386: el
 * «👀 Abrió su panorama de valor» era del equipo revisando la liga (solo existe en el botón «Copiar liga» del CRM) y lo
 * subió a caliente. Al usar el CRM se deja la cookie `hdv_equipo` en todo el dominio (.homedelvalle.mx, sin cifrar, 1 año);
 * las aperturas de ligas personales con esa cookie no se registran como del cliente.
 */
class Equipo
{
    public const COOKIE = 'hdv_equipo';

    public static function dominio(): ?string
    {
        $host = parse_url((string) config('app.url'), PHP_URL_HOST) ?: '';

        return str_contains($host, '.') && ! filter_var($host, FILTER_VALIDATE_IP) ? '.' . preg_replace('/^(www|admin|miportal)\./', '', $host) : null;
    }

    public static function esEquipo(?Request $r = null): bool
    {
        $r ??= request();
        if ($r->cookie(self::COOKIE) === '1') {
            return true;
        }
        $u = $r->user();

        return $u && ! in_array($u->role, ['client', 'cliente'], true);
    }
}
