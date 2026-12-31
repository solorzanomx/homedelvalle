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
    /** Entrada en vigor de la Ley de Relaciones Inquilinarias y Rentas Justas (registro digital de contratos). */
    public const RENTAS_JUSTAS = '2027-06-19';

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
        'rentas_justas' => 'Ya está en vigor la Ley de Rentas Justas (desde el ' . self::RENTAS_JUSTAS . ')',
        // Compraventa (2026-12-27)
        'varios_vendedores' => 'Hay más de un dueño',
        'apoderado' => 'Un dueño firma por medio de apoderado',
        'varios_compradores' => 'Hay más de un comprador',
        'vendedor_conyuge' => 'Un dueño está casado por sociedad conyugal (su cónyuge consiente)',
        'vendedor_extranjero' => 'El dueño es extranjero',
        'credito' => 'Parte del precio se paga con crédito (banco, Infonavit, Fovissste)',
        'infonavit' => 'El crédito es Infonavit, Fovissste o Cofinavit',
        'credito_infonavit' => 'Paga con crédito del Infonavit (cláusulas propias: avalúo, trámite, notario que elige el comprador)',
        'hipoteca' => 'El inmueble tiene hipoteca (ficha del inmueble: «Con hipoteca / gravamen»)',
        'jornada_notarial' => 'Se escritura en la Jornada Notarial (dato de la operación)',
        'oferta_aceptada' => 'Hay carta oferta aceptada (la promesa le da continuidad)',
        'credito_conyugal' => 'El crédito es conyugal (la forma de pago de la oferta lo dice)',
        'sucesion' => 'El inmueble viene de una herencia (ficha del inmueble: «Sucesión en trámite»)',
        'apartado' => 'El comprador dejó apartado',
        'pago_firma' => 'Hay pago a la firma de la promesa',
        'condominio' => 'Es departamento o casa en condominio',
    ];

    public static function aplica(?string $condicion, RentalProcess|\App\Models\Operation|null $r): bool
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

    private static function evalua(string $c, RentalProcess|\App\Models\Operation $r): bool
    {
        if ($r instanceof \App\Models\Operation) {
            return self::evaluaVenta($c, $r);
        }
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
            // El registro de contratos solo aplica desde que la ley entra en vigor (2026-12-29, Alejandro)
            'rentas_justas' => now()->toDateString() >= self::RENTAS_JUSTAS,
            default => true,   // una condición desconocida no esconde la cláusula (mejor que sobre a que falte)
        };
    }

    private static function evaluaVenta(string $c, \App\Models\Operation $op): bool
    {
        $op->loadMissing('property');
        $vend = \App\Support\PartesOperacion::vendedores($op);
        $oferta = \App\Support\Contratos\FuenteVenta::oferta($op);
        $forma = mb_strtolower((string) $oferta?->forma_pago);

        return match ($c) {
            'varios_vendedores' => $vend->count() > 1,
            'apoderado' => (bool) \App\Support\PartesOperacion::apoderadoDe($op),
            'varios_compradores' => \App\Support\PartesOperacion::compradores($op, $oferta)->count() > 1,
            'vendedor_conyuge' => $vend->contains(fn($v) => $v->marital_status === 'casado' && $v->marital_regime !== 'separacion_bienes'),
            'vendedor_extranjero' => (bool) $op->property?->vendedor_extranjero,
            'credito' => (bool) preg_match('/cr[eé]dito|infonavit|fovissste|cofinavit|hipotec|banc/u', $forma),
            'infonavit' => (bool) preg_match('/infonavit|fovissste|cofinavit/u', $forma),
            // Crédito Infonavit «puro» (2026-12-30): Fovissste y Cofinavit siguen con la cláusula general de crédito
            'credito_infonavit' => (bool) preg_match('/infonavit/u', $forma) && ! str_contains($forma, 'cofinavit'),
            'hipoteca' => $op->property?->legal_status === 'mortgage',
            'jornada_notarial' => (bool) $op->jornada_notarial,
            'oferta_aceptada' => (bool) $oferta,
            'credito_conyugal' => str_contains($forma, 'conyugal'),
            'sucesion' => $op->property?->legal_status === 'succession',
            'apartado' => (float) $oferta?->monto_apartado > 0,
            'pago_firma' => (float) $oferta?->pago_firma_contrato > 0,
            'condominio' => in_array($op->property?->property_type, ['Apartment', 'CondoHouse'], true),
            'vivienda' => in_array($op->property?->property_type, ['House', 'CondoHouse', 'Apartment'], true),
            'amueblado' => (bool) $op->property?->furnished,
            default => true,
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
