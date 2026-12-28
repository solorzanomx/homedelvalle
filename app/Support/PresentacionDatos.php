<?php

namespace App\Support;

use App\Models\Captacion;
use App\Models\DeveloperCompany;
use App\Models\Property;
use App\Models\Testimonial;

/**
 * Cifras REALES para la Presentación Inicial (2026-12-15, docs/funcionalidades/presentacion-datos-reales.md).
 *
 * Alejandro: «datos reales necesitamos». La Presentación traía cifras escritas a mano sin fuente (35 % menos oferta,
 * +8.5 % anual, 95 % nos recomiendan, 30+ desarrolladores, cap rate 6–8 %, un testimonio de «42 días»…). Regla:
 * toda cifra sale del CRM o del Observatorio; si no hay dato, la frase va SIN número (nunca se inventa uno).
 */
class PresentacionDatos
{
    /**
     * «Si no cumplimos lo que nos comprometemos a hacer, puedes terminar sin penalización» (2026-12-17). Solo se muestra en la
     * Presentación cuando el Acuerdo de Representación ya tenga esa cláusula. Desde 2026-12-27 la tiene (revision_terminacion de
     * ContratoExclusivaGeneratorService, con la decisión a los DIAS_DECISION días sin ofertas).
     */
    public const SALIDA_POR_INCUMPLIMIENTO = true;

    /** Años de Home del Valle en Benito Juárez: cifra oficial (docs/posicionamiento-marca.md, llms.txt). */
    public const ANIOS = 30;

    /** Inmuebles de HDV en promoción hoy (publicados y disponibles). */
    public static function enPromocion(): int
    {
        return rescue(fn () => Property::where('status', 'available')->count(), 0, false);
    }

    /** Constructoras y desarrolladoras en la cartera del CRM (Predios → Constructoras). */
    public static function constructoras(): int
    {
        return rescue(fn () => DeveloperCompany::count(), 0, false);
    }

    /** «Presentación directa a N constructoras…» o, sin cartera registrada, la frase sin número. */
    public static function fraseConstructoras(): string
    {
        $n = self::constructoras();

        return $n >= 3
            ? 'Presentación directa a las ' . $n . ' constructoras y desarrolladoras de nuestra cartera'
            : 'Presentación directa a constructoras y desarrolladoras de nuestra cartera';
    }

    /** Un testimonio REAL publicado (el destacado primero). null si no hay: la página no muestra ninguno. */
    public static function testimonio(): ?Testimonial
    {
        return rescue(fn () => Testimonial::where('is_active', true)->whereNotNull('content')
            ->orderByDesc('is_featured')->orderBy('sort_order')->first(), null, false);
    }

    /**
     * Mercado de la zona para la hoja 2, con su fuente: cada renglón dice cuántos anuncios y de qué mes.
     * $zm = PresentationGeneratorService::getZoneMarketData() (datos PUBLICADOS del Observatorio).
     */
    public static function renglonesZona(?array $zm): array
    {
        if (! $zm) {
            return [];
        }
        $filas = [];
        foreach (['nuevo' => 'Nuevo (0–5 años)', 'seminuevo' => 'Seminuevo (6–20 años)', 'antiguo' => 'Antiguo (más de 20)'] as $k => $lbl) {
            $s = $zm[$k] ?? null;
            if (! $s || ! $s->price_m2_low || ! $s->price_m2_high) {
                continue;
            }
            $filas[] = [
                'clave' => $k, 'etiqueta' => $lbl, 'bajo' => (float) $s->price_m2_low, 'alto' => (float) $s->price_m2_high,
                'n' => (int) ($s->sample_size ?: $s->listings_found), 'mes' => $s->period ? \Carbon\Carbon::parse($s->period)->locale('es')->isoFormat('MMMM YYYY') : null,
                'real' => $s->source === 'portales',
            ];
        }

        return $filas;
    }

    /** Categoría de antigüedad del inmueble con la MISMA regla del Observatorio (0–5 / 6–20 / +20). */
    public static function categoriaInmueble(?Captacion $c): ?string
    {
        $anio = $c?->property?->year_built;
        if (! $anio) {
            return null;
        }

        return ['new' => 'nuevo', 'mid' => 'seminuevo', 'old' => 'antiguo'][\App\Services\Market\PrecioMercado::categoria(max(0, now()->year - (int) $anio))] ?? null;
    }

    /** Dónde queda el inmueble en su colonia, de su Opinión de Valor (si la hay). */
    public static function posicion(Captacion $c): ?array
    {
        $v = app(\App\Services\PresentationGeneratorService::class)->valuacionDe($c);

        return $v ? (OpinionValorReporte::datos($v)['posicion'] ?? null) : null;
    }
}
