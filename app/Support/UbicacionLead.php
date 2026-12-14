<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Models\Post;

/**
 * Dónde está el inmueble de un lead y dónde vive él, y si un artículo sirve en todo el país (2026-12-14,
 * docs/funcionalidades/nutricion-leads.md). Alejandro, con una heredera de Nuevo León: «tener una parte donde digamos
 * este lead es de tal lugar, y la nutrición que hagamos que sea de esas zonas».
 *
 *  - Inmueble: lo que se capture (estado + ciudad) o, si no, lo que se deduce: colonia de Benito Juárez → CDMX.
 *  - Vive en: lo que se capture o, si no, el estado de su lada (81 → Nuevo León).
 *  - Artículos: `posts.alcance` = nacional | cdmx (o automático: los que hablan de la CDMX, sus colonias, SEDUVI o
 *    precios por colonia son «cdmx»). La nutrición manda artículos de la CDMX SOLO si el inmueble está en la CDMX; si
 *    está en otro estado o no se sabe, solo nacionales (ISR, sucesión, proceso de venta…).
 */
class UbicacionLead
{
    public const ESTADOS = ['CDMX', 'Estado de México', 'Aguascalientes', 'Baja California', 'Baja California Sur', 'Campeche', 'Chiapas', 'Chihuahua',
        'Coahuila', 'Colima', 'Durango', 'Guanajuato', 'Guerrero', 'Hidalgo', 'Jalisco', 'Michoacán', 'Morelos', 'Nayarit', 'Nuevo León', 'Oaxaca',
        'Puebla', 'Querétaro', 'Quintana Roo', 'San Luis Potosí', 'Sinaloa', 'Sonora', 'Tabasco', 'Tamaulipas', 'Tlaxcala', 'Veracruz', 'Yucatán',
        'Zacatecas', 'Extranjero'];

    public const ALCANCES = ['nacional' => 'Todo el país (ISR, sucesión, proceso…)', 'cdmx' => 'Solo CDMX (colonias, precios, SEDUVI…)'];

    /** Palabras que hacen «de la CDMX» a un artículo (slug, título o zona de mercado). */
    private const PALABRAS_CDMX = ['cdmx', 'ciudad-de-mexico', 'benito-juarez', 'del-valle', 'narvarte', 'napoles', 'xoco', 'letran-valle',
        'mixcoac', 'acacias', 'seduvi', 'predial', 'metro-cuadrado', 'precio-m2', 'colonias', 'vivir-en', 'precios-pros-contras', 'roma-norte', 'condesa', 'coyoacan'];

    /** Estado del inmueble: capturado, o CDMX si su colonia es de Benito Juárez. Null = no se sabe. */
    public static function inmuebleEstado(FormSubmission $l): ?string
    {
        if ($l->inmueble_estado) {
            return $l->inmueble_estado;
        }
        if ($l->zona === 'bj' || $l->lead_tag === 'LEAD_ANALIZA_PREDIO') {
            return 'CDMX';   // colonia de BJ o predio de SEDUVI de Benito Juárez
        }

        return null;
    }

    /** Dónde vive: capturado o el estado de su lada. */
    public static function viveEn(FormSubmission $l): ?string
    {
        if ($l->vive_en) {
            return $l->vive_en;
        }
        $lada = LeadSituacion::lada($l->phone);
        if (! $lada) {
            return null;
        }
        if (str_starts_with($lada, 'CDMX')) {
            return 'CDMX';
        }
        if (str_starts_with($lada, 'posible')) {
            return 'Extranjero';
        }

        return trim(explode('(', $lada)[0]);
    }

    public static function viveEnPorLada(FormSubmission $l): bool
    {
        return ! $l->vive_en && self::viveEn($l) !== null;
    }

    /** ¿El inmueble está en la CDMX? true / false / null (no se sabe). */
    public static function inmuebleEnCdmx(FormSubmission $l): ?bool
    {
        $e = self::inmuebleEstado($l);

        return $e === null ? null : $e === 'CDMX';
    }

    /** Alcance de un artículo: el que se eligió en el editor o el automático. */
    public static function alcance(Post $p): string
    {
        if (in_array($p->alcance, ['nacional', 'cdmx'], true)) {
            return $p->alcance;
        }
        if ($p->zona_mercado_slug) {
            return 'cdmx';
        }
        $t = \Illuminate\Support\Str::slug($p->slug . ' ' . $p->title);
        foreach (self::PALABRAS_CDMX as $w) {
            if (str_contains($t, $w)) {
                return 'cdmx';
            }
        }

        return 'nacional';
    }

    /** ¿Este artículo le sirve a este lead? Los de la CDMX, solo si su inmueble está en la CDMX. */
    public static function leSirve(Post $p, FormSubmission $l): bool
    {
        return self::alcance($p) === 'nacional' || self::inmuebleEnCdmx($l) === true;
    }

    /** Una línea para la ficha y para la IA. */
    public static function resumen(FormSubmission $l): ?string
    {
        $inm = self::inmuebleEstado($l);
        $vive = self::viveEn($l);
        if (! $inm && ! $vive) {
            return null;
        }

        return trim(($inm ? 'Inmueble en ' . $inm . ($l->inmueble_ciudad ? ' (' . $l->inmueble_ciudad . ')' : '') : 'Inmueble: no se sabe dónde')
            . ($vive ? ' · vive en ' . $vive . (self::viveEnPorLada($l) ? ' (por su lada)' : '') : ''));
    }
}
