<?php

namespace App\Support;

use App\Models\Client;
use App\Models\RentalAval;
use App\Models\VerificacionIne;

/**
 * Verificar la INE en la Lista Nominal (2026-12-29, docs/funcionalidades/verificacion-ine.md).
 *
 * La página del INE (listanominal.ine.mx/scpln) tiene reCAPTCHA: la consulta SIEMPRE la hace una persona, nunca el
 * sistema. El CRM deja listos los dos números (CIC e identificador del ciudadano, leídos de la franja del reverso), abre
 * la página, y registra el resultado con la captura como comprobante (para entregarla a la dueña).
 */
class VerificarIne
{
    public const URL = 'https://listanominal.ine.mx/scpln/';

    /**
     * Lee CIC e identificador del primer renglón de la franja del reverso: «IDMEX» + CIC (9) + 1 dígito + «<<» + 13 dígitos.
     * Modelos E a J: el identificador son los ÚLTIMOS 9 de esos 13; modelo D (ya no vigente): el OCR son los 13.
     *
     * @return array{cic: ?string, identificador: ?string}
     */
    public static function deFranja(?string $linea, ?string $modelo = null): array
    {
        $l = strtoupper(preg_replace('/\s+/', '', (string) $linea));
        if (! preg_match('/IDMEX(\d{9})\d?<+(\d{9,13})/', $l, $m)) {
            return ['cic' => null, 'identificador' => null];
        }
        $resto = $m[2];
        $identificador = strtoupper((string) $modelo) === 'D' ? $resto : substr($resto, -9);

        return ['cic' => $m[1], 'identificador' => $identificador];
    }

    /**
     * El CIC son los 9 dígitos que siguen a «IDMEX» (2026-12-29, incidente: la ficha traía «IDMEX1836577170» y el cotejo
     * comparaba 10 dígitos contra los 9 del INE). El 10.º dígito de la franja es verificador y NO es parte del CIC.
     * Acepta «IDMEX» + 9 o 10 dígitos, 9 dígitos, o 10 dígitos (quita el verificador); cualquier otra cosa → null.
     */
    public static function cic(?string $valor): ?string
    {
        $v = strtoupper(preg_replace('/[\s<]+/', '', (string) $valor));
        if (preg_match('/IDMEX(\d{9})/', $v, $m)) {
            return $m[1];
        }

        return preg_match('/^(\d{9})\d?$/', $v, $m) ? $m[1] : null;
    }

    /** Para guardar en `id_number`: si parece CIC de INE (con «IDMEX» o 10 dígitos) deja solo los 9; lo demás, tal cual. */
    public static function normalizarIdNumber($v): ?string
    {
        $v = trim((string) $v);
        if ($v === '') {
            return null;
        }
        $limpio = strtoupper(preg_replace('/[\s<]+/', '', $v));

        return (str_contains($limpio, 'IDMEX') || preg_match('/^\d{10}$/', $limpio)) && self::cic($limpio) ? self::cic($limpio) : $v;
    }

    /** La última verificación de una persona (cliente o aval). */
    public static function ultima(Client|RentalAval|null $p): ?VerificacionIne
    {
        if (! $p) {
            return null;
        }

        return VerificacionIne::query()->where($p instanceof RentalAval ? 'rental_aval_id' : 'client_id', $p->id)
            ->with(['documento', 'verificador'])->latest('verificado_at')->latest('id')->first();
    }

    /** ¿Verificada y vigente? */
    public static function vigente(Client|RentalAval|null $p): bool
    {
        return self::ultima($p)?->resultado === 'vigente';
    }
}
