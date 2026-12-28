<?php

namespace App\Support\Contratos;

use App\Models\RentalProcess;
use App\Support\TenantRoadmap;

/**
 * ¿Una cláusula de la plantilla aplica a ESTE trato? (2026-12-27). La plantilla vieja traía alternativas a mano
 * («[Si es DEPÓSITO: …]», «[Si es AVAL…]») que había que borrar antes de firmar; ahora cada cláusula dice cuándo aplica
 * (`contract_clauses.aplica_si`) y al generar el contrato solo se copian las que aplican.
 *
 * Sintaxis: condiciones separadas por coma = TODAS deben cumplirse; «!» niega. Vacío = siempre aplica.
 * Ej.: «garantia:aval», «pagares», «deposito», «obligado», «vivienda», «!estacionamiento».
 */
class CondicionesClausula
{
    public const CONDICIONES = [
        'garantia:aval' => 'La garantía es aval (fiador con inmueble)',
        'garantia:poliza' => 'La garantía es póliza jurídica',
        'garantia:deposito' => 'La garantía es solo depósito',
        'obligado' => 'Hay obligado solidario',
        'pagares' => 'Se firman pagarés',
        'deposito' => 'Hay depósito',
        'co_tenant' => 'Hay co-arrendatario',
        'vivienda' => 'Es vivienda (casa o departamento)',
        'estacionamiento' => 'Tiene cajón de estacionamiento',
        'amueblado' => 'Está amueblado',
        'aval_conyuge' => 'El aval está casado por sociedad conyugal (firma su cónyuge)',
    ];

    public static function aplica(?string $condicion, ?RentalProcess $r): bool
    {
        $condicion = trim((string) $condicion);
        if ($condicion === '' || ! $r) {
            return true;
        }
        foreach (array_filter(array_map('trim', explode(',', $condicion))) as $c) {
            $negada = str_starts_with($c, '!');
            $valor = self::evalua(ltrim($c, '!'), $r);
            if ($negada ? $valor : ! $valor) {
                return false;
            }
        }

        return true;
    }

    private static function evalua(string $c, RentalProcess $r): bool
    {
        $r->loadMissing('property');
        $ruta = TenantRoadmap::route($r);

        return match ($c) {
            'garantia:aval' => $ruta === TenantRoadmap::ROUTE_AVAL,
            'garantia:poliza' => $ruta === TenantRoadmap::ROUTE_POLIZA,
            'garantia:deposito' => $ruta === TenantRoadmap::ROUTE_DEPOSITO,
            'obligado' => (bool) $r->obligado_client_id || $ruta === TenantRoadmap::ROUTE_OBLIGADO,
            'pagares' => in_array($r->guarantee_type, ['pagares', 'aval_pagares', 'obligado_pagares'], true),
            'deposito' => (float) $r->deposit_amount > 0,
            'co_tenant' => (bool) $r->co_tenant_client_id,
            'vivienda' => in_array($r->property?->property_type, ['House', 'CondoHouse', 'Apartment'], true),
            'estacionamiento' => (int) $r->property?->parking > 0,
            'amueblado' => (bool) $r->property?->furnished,
            'aval_conyuge' => $ruta === TenantRoadmap::ROUTE_AVAL && (bool) $r->avales->first()?->necesitaConyuge(),
            default => true,   // una condición desconocida no esconde la cláusula (mejor que sobre a que falte)
        };
    }

    /** Ordinales para numerar al generar (las cláusulas condicionales no dejan huecos en la numeración). */
    public static function ordinal(int $n): string
    {
        $u = ['', 'PRIMERA', 'SEGUNDA', 'TERCERA', 'CUARTA', 'QUINTA', 'SEXTA', 'SÉPTIMA', 'OCTAVA', 'NOVENA'];
        $d = ['', 'DÉCIMA', 'VIGÉSIMA', 'TRIGÉSIMA', 'CUADRAGÉSIMA'];
        if ($n < 10) {
            return $u[$n];
        }
        $dec = intdiv($n, 10);
        $uni = $n % 10;

        return trim(($d[$dec] ?? (string) $n) . ($uni ? ' ' . $u[$uni] : ''));
    }

    public static function romano(int $n): string
    {
        return ['', 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X'][$n] ?? (string) $n;
    }
}
