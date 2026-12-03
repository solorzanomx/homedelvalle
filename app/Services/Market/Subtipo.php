<?php

namespace App\Services\Market;

use Illuminate\Database\Eloquent\Builder;

/**
 * Subtipos del Observatorio (2026-12-03, docs/funcionalidades/observatorio-y-valuacion.md): una casa sola, una casa
 * en condominio y una casa con uso comercial valen distinto, igual que una oficina y un local. Cada anuncio guarda
 * su subtipo (`market_comparables.subtipo`) para ir juntando historial aunque todavía no se publique.
 *
 *  house  → casa | condominio | uso_comercial
 *  office → oficina | local
 *
 * En la recolección y en PrecioMercado se usan "tipos de mercado": apartment, house (= casa sola), condo_house,
 * casa_comercial, office (= oficina), local, land.
 */
class Subtipo
{
    public const NOMBRES = [
        'casa' => 'Casa sola', 'condominio' => 'Casa en condominio', 'uso_comercial' => 'Casa con uso comercial u oficinas',
        'oficina' => 'Oficina', 'local' => 'Local comercial',
    ];

    /** Lo que dice el anunciante de una casa en condominio. */
    public const CONDOMINIO = '/condominio|town\s?house|conjunto (horizontal|residencial|de \d+ casas)|privada (de|con) \d+ casas|\d+ casas en (privada|conjunto)/iu';

    /** Casa que se vende/renta para oficinas o comercio (uso de suelo o vocación comercial). */
    public const USO_COMERCIAL = '/uso de suelo (comercial|mixto|de oficinas|para oficinas|habitacional (con|y) (oficinas|comercio))|uso mixto|uso comercial|ideal (para|como) (oficinas?|corporativo|consultorio|cl[ií]nica|escuela|restaurante|negocio|hotel|showroom)|para oficinas|funciona(ndo)? como oficinas|zonificaci[oó]n\s*:?\s*H[MOC]\b|\bH[MOC]\s*\d+\/\d+/iu';

    /** Tipo de mercado → [property_type guardado, subtipos que entran (null = sin clasificar todavía)]. */
    public const MERCADO = [
        'house' => ['house', ['casa', null]],
        'condo_house' => ['house', ['condominio']],
        'casa_comercial' => ['house', ['uso_comercial']],
        'office' => ['office', ['oficina', null]],
        'local' => ['office', ['local']],
    ];

    /** Subtipo de un anuncio según el tipo con el que se recolectó y lo que dice su título/descripción. */
    public static function detectar(string $tipo, ?string $titulo, ?string $descripcion = null): ?string
    {
        $texto = trim(($titulo ?? '') . "\n" . ($descripcion ?? ''));

        return match ($tipo) {
            'local' => 'local',
            'office' => preg_match('/\blocal(es)? comercial/iu', (string) $titulo) ? 'local' : 'oficina',
            'house' => match (true) {
                (bool) preg_match(self::USO_COMERCIAL, $texto) => 'uso_comercial',
                (bool) preg_match(self::CONDOMINIO, $texto) => 'condominio',
                default => 'casa',
            },
            default => null,
        };
    }

    /** property_type con el que se guarda un tipo de recolección/mercado. */
    public static function propertyType(string $tipo): string
    {
        return self::MERCADO[$tipo][0] ?? $tipo;
    }

    /** Aplica a una consulta de market_comparables el property_type y los subtipos de un tipo de mercado. */
    public static function filtrar(Builder $q, string $tipo): Builder
    {
        if (! isset(self::MERCADO[$tipo])) {
            return $q->where('property_type', $tipo);
        }
        [$pt, $subs] = self::MERCADO[$tipo];
        $q->where('property_type', $pt);
        $valores = array_values(array_filter($subs));

        return in_array(null, $subs, true)
            ? $q->where(fn ($w) => $w->whereIn('subtipo', $valores)->orWhereNull('subtipo'))
            : $q->whereIn('subtipo', $valores);
    }
}
