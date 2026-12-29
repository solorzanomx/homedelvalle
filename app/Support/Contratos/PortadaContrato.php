<?php

namespace App\Support\Contratos;

use App\Models\Client;
use App\Models\Contract;
use App\Models\SiteSetting;
use App\Models\User;
use App\Support\PartesOperacion;
use Illuminate\Support\Carbon;

/**
 * Portada de todo contrato (renta y promesa de compraventa), 2026-12-29, sobre el Word de Alejandro
 * (docs/funcionalidades/contrato-arrendamiento-2027.md): tipo, los dos apellidos de cada parte (empresa = razón social),
 * vigencia, inmueble, asesor del trato y datos de Home del Valle. Hoja aparte, sin encabezado ni rúbricas:
 * ContractService::generateVersion la renderiza sola y la une con FPDI antes del cuerpo.
 */
class PortadaContrato
{
    public static function datos(Contract $c, ?string $folio = null, ?int $version = null): array
    {
        $r = $c->rentalProcess;
        $op = $c->operation;
        $venta = $c->type === 'sale' || ($op && ! $r);
        $p = $r?->property ?? $op?->property;

        if ($venta && $op) {
            $parte1 = PartesOperacion::vendedores($op)->first();
            $parte2 = PartesOperacion::compradores($op, FuenteVenta::oferta($op))->first();
            $asesor = $op->user ?? $op->client?->assignedUser;
            $vigencia = (string) now()->year;
        } else {
            $parte1 = $r?->ownerClient;
            $parte2 = $r?->tenantClient;
            $asesor = $r?->user ?? $r?->tenantClient?->assignedUser;
            $vigencia = self::vigencia($r?->lease_start_date, $r?->lease_end_date);
        }
        $s = SiteSetting::first();
        $colonia = trim((string) $p?->colony);

        return [
            'tipo' => $venta ? ['CONTRATO DE PROMESA DE', 'COMPRAVENTA'] : ['CONTRATO DE', 'ARRENDAMIENTO'],
            'partes' => array_values(array_filter([self::apellidos($parte1), self::apellidos($parte2)])),
            'control' => implode('  ·  ', array_filter([$folio ? 'Folio ' . $folio : null, $version ? 'Versión ' . $version : null,
                'Emitido el ' . now()->locale('es')->isoFormat('D [de] MMMM [de] YYYY')])),
            'vigencia' => $vigencia,
            'calle' => self::mayus(Frases::calleConInterior($p)),
            'colonia' => $colonia === '' ? '' : (preg_match('/^col(\.|onia)?\s/i', $colonia) ? $colonia : 'Colonia ' . $colonia),
            'ciudad' => $p?->city && preg_match('/m[eé]xico|cdmx|ciudad|benito|\bdf\b/i', $p->city) ? 'Ciudad de México' : trim((string) $p?->city),
            'asesor' => $asesor instanceof User ? ['nombre' => $asesor->name, 'telefono' => self::telefono($asesor->phone), 'correo' => $asesor->email] : null,
            'hdv' => ['telefono' => self::telefono($s?->contact_phone ?: $s?->whatsapp_number), 'correo' => $s?->contact_email ?: 'contacto@homedelvalle.mx', 'web' => 'www.homedelvalle.mx'],
            'logo' => public_path('img/logo-portada-contrato.jpg'),
        ];
    }

    /** Los dos apellidos (Datos legales); empresa = su razón social; sin apellidos capturados, el nombre completo. */
    public static function apellidos(?Client $c): string
    {
        if (! $c) {
            return '';
        }
        if ($c->is_company && $c->company_name) {
            return self::mayus($c->company_name);
        }
        $ap = trim(($c->last_name_paterno ?? '') . ' ' . ($c->last_name_materno ?? ''));

        return self::mayus($ap !== '' ? $ap : (string) $c->name);
    }

    /** 2027-01-01 → 2027-12-31 = «2027»; si cruza de año, «2026–2027». */
    public static function vigencia($inicio, $fin): string
    {
        $a = $inicio ? Carbon::parse($inicio)->year : null;
        $b = $fin ? Carbon::parse($fin)->year : null;

        return match (true) {
            $a && $b && $a !== $b => $a . '–' . $b,
            (bool) ($a ?: $b) => (string) ($a ?: $b),
            default => '',
        };
    }

    /** «5512345678» → «55 1234 5678». */
    public static function telefono(?string $t): string
    {
        $d = preg_replace('/\D/', '', (string) $t);
        $d = strlen($d) === 12 && str_starts_with($d, '52') ? substr($d, 2) : $d;

        return strlen($d) === 10 ? substr($d, 0, 2) . ' ' . substr($d, 2, 4) . ' ' . substr($d, 6) : trim((string) $t);
    }

    private static function mayus(string $t): string
    {
        return mb_strtoupper(trim(preg_replace('/\s+/', ' ', $t)));
    }
}
