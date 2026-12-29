<?php

namespace App\Support\Contratos;

use App\Models\Client;
use App\Models\Property;
use Illuminate\Support\Carbon;

/** Frases de contrato que se arman con los datos que haya (2026-12-27): si falta un dato, la parte se omite. */
class Frases
{
    public static function generales(?Client $c): string
    {
        if (! $c) {
            return '';
        }
        $civiles = ['soltero' => ['soltero', 'soltera'], 'casado' => ['casado', 'casada'], 'divorciado' => ['divorciado', 'divorciada'],
            'viudo' => ['viudo', 'viuda'], 'union_libre' => ['en unión libre', 'en unión libre']];
        $f = $c->gender === 'M' ? 1 : 0;
        $x = array_filter([
            $c->nationality ? 'de nacionalidad ' . mb_strtolower($c->nationality) : null,
            'mayor de edad',
            $c->marital_status && isset($civiles[$c->marital_status]) ? 'de estado civil ' . $civiles[$c->marital_status][$f]
                . ($c->marital_status === 'casado' && $c->marital_regime ? ' bajo el régimen de ' . ($c->marital_regime === 'separacion_bienes' ? 'separación de bienes' : 'sociedad conyugal') : '') : null,
            $c->occupation ? 'de ocupación ' . mb_strtolower($c->occupation) : null,
            self::identificacion($c->id_type, $c->id_number, $c->clave_elector),
            $c->curp ? 'con CURP ' . strtoupper($c->curp) : null,
            $c->rfc ? 'RFC ' . strtoupper($c->rfc) : null,
        ]);

        return count($x) > 1 ? ', ' . implode(', ', $x) : '';
    }

    public static function nombre(?Client $c): string
    {
        return $c ? mb_strtoupper(\App\Support\PartesOperacion::nombre($c)) : '';
    }

    /** «NOMBRE, persona física, de nacionalidad…, con domicilio para notificaciones en …» */
    /**
     * Cómo se identifica (2026-12-29): con INE, por su CLAVE DE ELECTOR (es de la persona y no cambia con una reposición;
     * es lo que se estila ante notario). Sin clave capturada, el número de la credencial como antes; pasaporte por su número.
     */
    public static function identificacion(?string $tipo, ?string $numero, ?string $clave): ?string
    {
        if ($tipo === 'pasaporte') {
            return $numero ? 'quien se identifica con pasaporte número ' . $numero : null;
        }
        if ($clave) {
            return 'quien se identifica con credencial para votar expedida por el Instituto Nacional Electoral, con clave de elector ' . strtoupper($clave);
        }

        return $numero ? 'quien se identifica con credencial para votar número ' . $numero : null;
    }

    public static function persona(Client $c): string
    {
        $dom = trim((string) $c->legal_address);

        return self::nombre($c) . ', persona física' . self::generales($c) . ($dom ? ', con domicilio para oír y recibir notificaciones en ' . $dom : '');
    }

    /**
     * Calle y número con el número interior (2026-12-28: el contrato de renta salía sin el departamento).
     * Si la calle ya trae ese interior escrito («Int. 4», «Depto 4»), no lo repite.
     */
    public static function calleConInterior(?Property $p): string
    {
        $calle = trim((string) $p?->address);
        $int = trim((string) $p?->interior_number);
        if ($int === '') {
            return $calle;
        }
        if (preg_match('/\b(int|interior|depto|dpto|departamento|depa|casa|local|oficina|piso)\b\.?\s*(n[uú]m\.?\s*)?' . preg_quote($int, '/') . '\b/iu', $calle)) {
            return $calle;
        }
        $etiqueta = preg_match('/^(int|interior|depto|dpto|departamento|depa|casa|local|oficina|piso)\b/iu', $int) ? '' : 'interior ';

        return trim($calle . ($calle !== '' ? ', ' : '') . $etiqueta . $int);
    }

    public static function direccionInmueble(?Property $p): string
    {
        return implode(', ', array_filter([
            self::calleConInterior($p), $p?->colony ? 'colonia ' . $p->colony : null,
            $p?->city && preg_match('/m[eé]xico|cdmx|ciudad|benito|\bdf\b/i', $p->city) ? 'Ciudad de México' : $p?->city,
            $p?->zipcode ? 'C.P. ' . $p->zipcode : null,
        ], fn($v) => trim((string) $v) !== ''));
    }

    public static function acreditaInmueble(?Property $p): string
    {
        if (! $p) {
            return '';
        }
        $partes = [];
        if ($p->escritura_numero) {
            $partes[] = 'mediante la escritura pública número ' . $p->escritura_numero
                . ($p->escritura_fecha ? ' de fecha ' . Carbon::parse($p->escritura_fecha)->locale('es')->isoFormat('D [de] MMMM [de] YYYY') : '')
                . ($p->notario_nombre ? ', otorgada ante el Notario Público ' . ($p->notario_numero ? 'número ' . $p->notario_numero . ' ' : '') . ($p->notario_plaza ? 'de ' . $p->notario_plaza . ', ' : '') . 'Lic. ' . $p->notario_nombre : '');
        }
        if ($p->folio_real) {
            $partes[] = 'inscrita en el Registro Público de la Propiedad y de Comercio de la Ciudad de México bajo el folio real ' . $p->folio_real;
        }

        return $partes ? ' Que acredita la propiedad ' . implode(', ', $partes) . '.' : '';
    }

    public static function dinero(float $m): string
    {
        return '$' . number_format($m, 2) . ' (' . \App\Support\NumeroALetras::pesosMonedaNacional($m) . ')';
    }

    public static function lista(array $x): string
    {
        $x = array_values(array_filter($x));

        return count($x) > 1 ? implode('; ', array_slice($x, 0, -1)) . '; y ' . end($x) : ($x[0] ?? '');
    }

    public static function contacto(string $rol, ?Client $c): ?string
    {
        if (! $c) {
            return null;
        }
        $mail = $c->email && ! str_contains($c->email, '@sin-correo') ? $c->email : null;
        $tel = $c->whatsapp ?: $c->phone;
        $d = array_filter([$mail ? 'correo electrónico ' . $mail : null, $tel ? 'WhatsApp ' . $tel : null]);

        return $d ? "{$rol} " . self::nombre($c) . ': ' . implode(' y ', $d) : null;
    }
}
