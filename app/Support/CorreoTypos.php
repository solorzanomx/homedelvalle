<?php

namespace App\Support;

/**
 * Correos con el dominio mal escrito (2026-12-14: una lead dictó «…@gmai.com» y nunca le habría llegado nada).
 * Solo los errores comunes de los dominios que más usa la gente en México; si no está en la lista, no adivina.
 */
class CorreoTypos
{
    private const DOMINIOS = [
        'gmai.com' => 'gmail.com', 'gmal.com' => 'gmail.com', 'gmial.com' => 'gmail.com', 'gamil.com' => 'gmail.com', 'gnail.com' => 'gmail.com',
        'gmail.co' => 'gmail.com', 'gmail.con' => 'gmail.com', 'gmail.cm' => 'gmail.com', 'gmail.om' => 'gmail.com', 'gmaill.com' => 'gmail.com', 'gmail.comm' => 'gmail.com',
        'hotmal.com' => 'hotmail.com', 'hotmial.com' => 'hotmail.com', 'hotmai.com' => 'hotmail.com', 'hotmail.co' => 'hotmail.com', 'hotmail.con' => 'hotmail.com', 'hotmil.com' => 'hotmail.com', 'homail.com' => 'hotmail.com',
        'outlok.com' => 'outlook.com', 'outllok.com' => 'outlook.com', 'outlook.co' => 'outlook.com', 'outlook.con' => 'outlook.com',
        'yaho.com' => 'yahoo.com', 'yahooo.com' => 'yahoo.com', 'yahoo.con' => 'yahoo.com', 'yahoo.com.m' => 'yahoo.com.mx', 'yahoo.mx' => 'yahoo.com.mx',
        'iclod.com' => 'icloud.com', 'icloud.co' => 'icloud.com', 'icoud.com' => 'icloud.com', 'live.co' => 'live.com', 'live.con' => 'live.com',
        'prodigy.net' => 'prodigy.net.mx',
    ];

    /** El correo corregido si el dominio tiene un error común; null si se ve bien o no se sabe. */
    public static function sugerencia(?string $correo): ?string
    {
        $c = mb_strtolower(trim((string) $correo));
        if (! str_contains($c, '@')) {
            return null;
        }
        [$usuario, $dominio] = explode('@', $c, 2);

        return isset(self::DOMINIOS[$dominio]) ? $usuario . '@' . self::DOMINIOS[$dominio] : null;
    }
}
