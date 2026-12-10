<?php

namespace App\Support;

use App\Models\Property;
use App\Models\PropertyValuation;
use App\Models\User;
use App\Services\Valuation\ValuationEngine;

/**
 * Paquete de entrega para el dueño (2026-12-09, docs/funcionalidades/paquete-entrega.md).
 * El documento que se le ENTREGA EN PERSONA en la visita 2 (manuales «Captar exclusivas por carta» y «Atender los
 * leads de Vende a desarrolladora»): lo que permite su predio (SEDUVI + catastro), cuánto vale como casa y como
 * terreno, sus 3 rutas (casa, contado a constructora, permuta), lo que le quedaría en mano y cómo trabajaríamos.
 * Todo sale de datos ya calculados: la ficha técnica (FichaPredioData) y la Opinión de Valor (ValuationEngine:
 * comparables + valor por terreno residual). Nada lo redacta la IA. A diferencia de la ficha para constructoras,
 * este SÍ es para el dueño: lleva su dirección y su valor, pero nunca el análisis interno (ROI, oferta máxima).
 */
class PaqueteEntrega
{
    /** Valuación que se puede entregar: la última finalizada o entregada (no borradores). */
    public static function valuacion(Property $p): ?PropertyValuation
    {
        return $p->valuations()->whereIn('status', ['final', 'delivered'])->latest()->first();
    }

    /** Qué falta para poder generarlo (vacío = listo). */
    public static function faltantes(Property $p): array
    {
        $v = self::valuacion($p);
        $f = [];
        if (! $v) {
            $f[] = 'Una Opinión de Valor finalizada de este inmueble.';
        } elseif (empty(($v->base_meta ?? [])['terreno'])) {
            $f[] = 'Que la Opinión de Valor traiga el valor por terreno: casa de 40 años o más (o terreno) con la zonificación de SEDUVI cargada.';
        }
        if (! ($p->developmentProfile?->seduvi_data['encontrado'] ?? false)) {
            $f[] = 'La consulta de SEDUVI de su predio (tarjeta «SEDUVI y catastro» de la ficha o Perfil técnico; si no sale por dirección, búscalo por cuenta catastral).';
        }

        return $f;
    }

    public static function datos(Property $p, ?User $asesor = null): array
    {
        $v = self::valuacion($p);
        $predio = FichaPredioData::build($p, $asesor);
        $bm = $v?->base_meta ?? [];
        $t = $bm['terreno'] ?? null;
        $margen = ['high' => 0.06, 'medium' => 0.09, 'low' => 0.12][$v?->confidence ?? 'low'] ?? 0.12;
        $r = fn (float $x) => (int) (round($x / 10000) * 10000);

        // Como casa: lo que dicen los comparables (antes de que el valor por terreno lo suba)
        $casa = null;
        if ($v && ($bm['metodo'] ?? null) !== 'terreno' && (float) $v->adjusted_price_m2 > 0) {
            $mid = (float) $v->adjusted_price_m2 * ValuationEngine::superficiePonderada($v);
            $casa = ['bajo' => $r($mid * (1 - $margen)), 'medio' => $r($mid), 'alto' => $r($mid * (1 + $margen))];
        }
        // Como terreno: lo que una constructora puede pagar por el predio (método residual con SEDUVI)
        $terreno = $t && ($t['oferta'] ?? 0) > 0
            ? ['bajo' => $r($t['oferta'] * 0.91), 'medio' => $r($t['oferta']), 'alto' => $r($t['oferta'] * 1.09)]
            : null;
        $condominio = (bool) ($t['condominio'] ?? false);

        // Permuta: el valor del terreno en m² de departamento nuevo al precio de venta de obra nueva de su zona
        $permutaM2 = ($terreno && ($t['precio_venta_nuevo_m2'] ?? 0) > 0) ? (int) round($terreno['medio'] / $t['precio_venta_nuevo_m2'] / 5) * 5 : null;

        // Condominio: vender como terreno requiere a TODOS los condóminos; nunca se recomienda esa ruta por default
        $mejor = match (true) {
            $condominio && $casa => 'casa',
            $terreno && $casa => $terreno['medio'] >= $casa['medio'] ? 'terreno' : 'casa',
            (bool) $terreno => 'terreno',
            default => 'casa',
        };
        $base = $mejor === 'terreno' ? $terreno['medio'] ?? 0 : ($casa['medio'] ?? 0);
        $comision = $base * OpinionValorReporte::COMISION;

        $dueno = $p->owner;
        $nombre = $dueno ? trim(($dueno->first_name ?? '') . ' ' . ($dueno->last_name_paterno ?? '')) ?: $dueno->name : null;

        return [
            'p' => $p,
            'v' => $v,
            'predio' => $predio,
            'dueno' => $nombre,
            'direccion' => $p->address ?: ($predio['direccion_publica'] ?? ''),
            'casa' => $casa,
            'terreno' => $terreno,
            'condominio' => $condominio,
            'diferencia' => ($casa && $terreno) ? $terreno['medio'] - $casa['medio'] : null,
            'diferencia_pct' => ($casa && $terreno && $casa['medio'] > 0) ? (int) round(($terreno['medio'] / $casa['medio'] - 1) * 100) : null,
            'permuta_m2' => $permutaM2,
            'precio_nuevo_m2' => $t['precio_venta_nuevo_m2'] ?? null,
            'viviendas' => $t['viviendas'] ?? ($predio['viviendas'] ?? null),
            'mejor' => $mejor,
            'neto' => $base > 0 ? ['precio' => $r($base), 'comision' => (int) round($comision), 'antes_isr' => $r($base - $comision)] : null,
            'fecha' => now()->locale('es')->isoFormat('D [de] MMMM [de] YYYY'),
            'folio' => 'PE-' . $p->id . '-' . now()->format('ymd'),
            'asesor' => [
                'nombre' => $predio['agente_nombre'] ?? 'Home del Valle',
                'tel' => $predio['agente_tel'] ?? null,
                'email' => $predio['agente_email'] ?? 'contacto@homedelvalle.mx',
            ],
        ];
    }
}
