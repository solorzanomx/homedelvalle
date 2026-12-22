<?php

namespace App\Support;

use Carbon\Carbon;

/** Cumpleaños (2026-12-22, docs/funcionalidades/cumpleanos.md): solo día y mes importan; el año fijo es 2000 (bisiesto). */
class Cumpleanos
{
    public const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    /** Fecha de nacimiento a partir del CURP (AAMMDD en las posiciones 5-10). null si no es válido. */
    public static function deCurp(?string $curp): ?string
    {
        $c = strtoupper(trim((string) $curp));
        if (! preg_match('/^[A-Z]{4}(\d{2})(\d{2})(\d{2})[HMX]/', $c, $m)) {
            return null;
        }
        // Posición 17: dígito = nacido antes de 2000, letra = 2000 o después
        $siglo = isset($c[16]) && ctype_alpha($c[16]) ? 2000 : 1900;
        if (! checkdate((int) $m[2], (int) $m[3], $siglo + (int) $m[1])) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $siglo + (int) $m[1], $m[2], $m[3]);
    }

    /** Día y mes de un formulario → fecha (año 2000). null si falta o no existe. */
    public static function deDiaMes($dia, $mes): ?string
    {
        if (! $dia || ! $mes || ! checkdate((int) $mes, (int) $dia, 2000)) {
            return null;
        }

        return sprintf('2000-%02d-%02d', $mes, $dia);
    }

    public static function texto($fecha): ?string
    {
        if (! $fecha) {
            return null;
        }
        $f = $fecha instanceof Carbon ? $fecha : Carbon::parse($fecha);

        return $f->day . ' de ' . self::MESES[$f->month - 1];
    }
}
