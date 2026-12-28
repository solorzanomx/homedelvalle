<?php

namespace App\Support\Seguridad;

use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\SvgWriter;

/**
 * Códigos de 6 dígitos que cambian cada 30 s (RFC 6238), los mismos de Google Authenticator, Microsoft Authenticator
 * o 1Password. Sin paquete externo: son ~40 líneas estándar y así no sumamos otra dependencia que vigilar.
 */
class Totp
{
    private const B32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function nuevoSecreto(): string
    {
        return self::base32(random_bytes(20));
    }

    public static function pasoActual(?int $ahora = null): int
    {
        return intdiv($ahora ?? time(), 30);
    }

    public static function codigo(string $secreto, int $paso): string
    {
        $hash = hash_hmac('sha1', pack('J', $paso), self::desdeBase32($secreto), true);
        $o = ord($hash[19]) & 0x0F;
        $n = ((ord($hash[$o]) & 0x7F) << 24) | (ord($hash[$o + 1]) << 16) | (ord($hash[$o + 2]) << 8) | ord($hash[$o + 3]);

        return str_pad((string) ($n % 1000000), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Acepta el código del paso actual y el de ±30 s (relojes desfasados). Devuelve el paso usado, o null.
     * Un paso ≤ $ultimoPaso se rechaza: el mismo código no sirve dos veces.
     */
    public static function verificar(string $secreto, string $codigo, ?int $ultimoPaso = null, ?int $ahora = null): ?int
    {
        $codigo = preg_replace('/\D/', '', $codigo);
        if (strlen($codigo) !== 6) {
            return null;
        }
        $actual = self::pasoActual($ahora);
        foreach ([$actual, $actual - 1, $actual + 1] as $paso) {
            if ($ultimoPaso !== null && $paso <= $ultimoPaso) {
                continue;
            }
            if (hash_equals(self::codigo($secreto, $paso), $codigo)) {
                return $paso;
            }
        }

        return null;
    }

    public static function uri(string $email, string $secreto): string
    {
        $emisor = 'Home del Valle';

        return 'otpauth://totp/' . rawurlencode($emisor . ':' . $email) . '?secret=' . $secreto . '&issuer=' . rawurlencode($emisor) . '&digits=6&period=30';
    }

    public static function qrSvg(string $uri): string
    {
        return (new SvgWriter())->write(new QrCode(data: $uri, size: 220, margin: 0))->getString();
    }

    public static function base32(string $bytes): string
    {
        $bits = '';
        foreach (str_split($bytes) as $c) {
            $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::B32[bindec(str_pad($chunk, 5, '0'))];
        }

        return $out;
    }

    public static function desdeBase32(string $b32): string
    {
        $bits = '';
        foreach (str_split(strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $b32))) as $c) {
            $bits .= str_pad(decbin(strpos(self::B32, $c)), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }

        return $out;
    }
}
