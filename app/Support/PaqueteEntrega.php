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

    /**
     * Versión del paquete: «predio» (casa o terreno: casa vs. terreno, constructora, permuta) o «depto»
     * (departamento y demás: valor, posición en su colonia, 3 precios de salida, vender o rentar, neto). 2026-12-09.
     */
    public static function tipo(Property $p): string
    {
        return in_array($p->property_type, ['House', 'CondoHouse', 'Land'], true) ? 'predio' : 'depto';
    }

    /** Qué falta para poder generarlo (vacío = listo). */
    public static function faltantes(Property $p): array
    {
        $v = self::valuacion($p);
        $f = [];
        if (! $v) {
            return ['Una Opinión de Valor finalizada de este inmueble.'];
        }
        if (self::tipo($p) === 'depto') {
            return (float) $v->total_value_mid > 0 ? [] : ['Que la Opinión de Valor tenga un valor estimado.'];
        }
        if (empty(($v->base_meta ?? [])['terreno'])) {
            $f[] = 'Que la Opinión de Valor traiga el valor por terreno: casa de 40 años o más (o terreno) con la zonificación de SEDUVI cargada.';
        }
        if (! ($p->developmentProfile?->seduvi_data['encontrado'] ?? false)) {
            $f[] = 'La consulta de SEDUVI de su predio (tarjeta «SEDUVI y catastro» de la ficha o Perfil técnico; si no sale por dirección, búscalo por cuenta catastral).';
        }

        return $f;
    }

    /** Paquete de departamento: todo sale de OpinionValorReporte (lo mismo que el PDF de la Opinión de Valor). */
    public static function datosDepto(Property $p, ?User $asesor = null): array
    {
        $v = self::valuacion($p);
        $rep = OpinionValorReporte::datos($v);
        $dueno = $p->owner;
        $nombre = $dueno ? trim(($dueno->first_name ?? '') . ' ' . ($dueno->last_name_paterno ?? '')) ?: $dueno->name : null;
        $asesor ??= auth()->user();
        $r = fn (float $x) => (int) (round($x / 10000) * 10000);

        return $rep + [
            'p' => $p, 'v' => $v, 'dueno' => $nombre,
            'direccion' => $p->address ?: $p->title,
            'colonia' => $p->colony ?: $p->marketColonia?->name,
            'valor' => ['bajo' => $r((float) $v->total_value_low), 'medio' => $r((float) $v->total_value_mid), 'alto' => $r((float) $v->total_value_high)],
            'm2' => $v->input_m2_const ?: $v->input_m2_total,
            'recamaras' => $v->input_bedrooms ?: $p->bedrooms,
            'banos' => $v->input_bathrooms ?: $p->bathrooms,
            'cajones' => $v->input_parking ?? $p->parking,
            'fecha' => now()->locale('es')->isoFormat('D [de] MMMM [de] YYYY'),
            'folio' => 'PE-' . $p->id . '-' . now()->format('ymd'),
            'asesor' => [
                'nombre' => $asesor?->full_name ? \Illuminate\Support\Str::title(\Illuminate\Support\Str::lower($asesor->full_name)) : 'Home del Valle',
                'tel' => $asesor?->phone,
                'email' => $asesor?->email ?: 'contacto@homedelvalle.mx',
            ],
        ];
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
