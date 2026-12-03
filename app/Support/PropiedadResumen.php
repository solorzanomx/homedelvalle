<?php

namespace App\Support;

use App\Models\Operation;
use App\Models\Property;
use Illuminate\Support\Collection;

/**
 * "En qué va y qué le falta" de una propiedad, para su ficha (2026-11-29).
 * docs/funcionalidades/ficha-propiedad-resumen.md — mismo espíritu que ClienteResumen. Solo lee.
 */
class PropiedadResumen
{
    public const FOTOS_MINIMAS = 8;

    private const TIPO_OP = ['captacion' => 'Captación', 'venta' => 'Venta', 'renta' => 'Renta', 'comprador' => 'Compra', 'inquilino' => 'Busca rentar'];

    public static function para(Property $p, Collection $operations, Collection $interactions, array $sellerChecklist = [], ?Collection $sellerDocuments = null): array
    {
        [$estado, $color] = ClienteResumen::estadoInmueble($p->status);
        // Si hay varias activas, la que va más adelante: venta/renta antes que captación
        $orden = ['venta' => 0, 'renta' => 1, 'captacion' => 2];
        $activa = $operations->where('status', 'active')->sortBy(fn ($o) => $orden[$o->type] ?? 3)->first();
        $visitas = $interactions->where('type', 'visit');
        $conOpinion = $visitas->whereNotNull('feedback_submitted_at')->sortByDesc('feedback_submitted_at')->first();

        return [
            'estado' => $estado,
            'estado_color' => $color,
            'operacion' => $activa ? [
                'texto' => (self::TIPO_OP[$activa->type] ?? ucfirst($activa->type)) . ' · ' . $activa->stage_label,
                'color' => Operation::STAGE_COLORS[$activa->stage] ?? '#64748b',
                'url' => route('operations.show', $activa),
                'mas' => max(0, $operations->where('status', 'active')->count() - 1),
            ] : null,
            'visitas' => $visitas->count(),
            'proxima_visita' => $visitas->filter(fn ($v) => $v->scheduled_at && $v->scheduled_at->isFuture())->sortBy('scheduled_at')->first()?->scheduled_at,
            'ultima_opinion' => $conOpinion ? [
                'reaccion' => ['liked' => 'Le gustó', 'neutral' => 'Tiene dudas', 'disliked' => 'No le convenció'][$conOpinion->visitor_reaction] ?? 'Opinó',
                'precio' => ['fair' => 'precio justo', 'negotiable' => 'precio negociable', 'high' => 'precio alto'][$conOpinion->price_perception] ?? null,
            ] : null,
            'falta' => self::falta($p, $sellerChecklist, $sellerDocuments ?? collect()),
        ];
    }

    /** Lo que le falta para venderse/rentarse bien. Cada item: [texto, ancla o url]. */
    public static function falta(Property $p, array $sellerChecklist, Collection $sellerDocuments): array
    {
        if (in_array($p->status, ['sold', 'rented', 'archived'], true)) {
            return [];
        }
        $f = [];
        $fotos = (int) $p->photos()->count() + ($p->photo ? 1 : 0);
        if ($fotos === 0) {
            $f[] = ['Sin fotos', route('properties.edit', [$p, 'tab' => 'fotos'])];
        } elseif ($fotos < self::FOTOS_MINIMAS) {
            $f[] = ["Solo {$fotos} fotos (mínimo " . self::FOTOS_MINIMAS . ')', route('properties.edit', [$p, 'tab' => 'fotos'])];
        }
        // Galería (2026-12-03): espacios que un comprador espera ver y todavía no tienen foto
        if ($fotos && ($faltan = \App\Support\FotoInmueble::faltan($p))) {
            $f[] = ['Faltan fotos de: ' . implode(', ', $faltan), route('properties.edit', [$p, 'tab' => 'fotos'])];
        }
        if (! (float) $p->price) {
            $f[] = ['Sin precio', route('properties.edit', $p)];
        }
        if (! $p->client_id) {
            $f[] = ['Sin propietario ligado', route('properties.edit', $p)];
        }
        if (! $p->latitude || ! $p->longitude) {
            $f[] = ['Sin ubicación en el mapa', route('properties.edit', $p)];
        }
        if (in_array($p->property_type, ['Land', 'House'], true) && $p->operation_type === 'sale'
            && ! ($p->developmentProfile?->seduvi_data['encontrado'] ?? false)) {
            $f[] = ['SEDUVI sin consultar', '#seduvi'];
        }
        // 2026-12-03 "capturar una vez": lo que la Opinión de Valor necesita y ya no se re-captura
        if ($p->property_type !== 'Land') {
            $sinDato = array_keys(array_filter(['m²' => ! (float) ($p->construction_area ?: $p->area), 'año' => ! $p->year_built, 'conservación' => ! $p->condition]));
            if ($sinDato) {
                $f[] = ['Para valuar falta: ' . implode(', ', $sinDato), route('properties.edit', $p)];
            }
        }
        if (in_array($p->operation_type, ['rental', 'temporary_rental'], true) && ! $p->minimum_lease_months && $p->allows_pets === null) {
            $f[] = ['Sin condiciones de renta (plazo, mascotas)', route('properties.edit', $p)];
        }
        if ($p->operation_type === 'sale' && ! $p->folio_real && ! $p->escritura_numero) {
            $f[] = ['Sin datos de la escritura', route('properties.edit', $p)];
        }
        if ($sellerChecklist) {
            // Solo lo que se le pide al propietario; lo de la notaría (NOTARIAL) no cuenta aquí
            $faltanDocs = collect(array_keys($sellerChecklist))
                ->reject(fn ($cat) => isset(SellerDocumentChecklist::NOTARIAL[$cat]) || $sellerDocuments->has($cat))->count();
            if ($faltanDocs) {
                $f[] = ["{$faltanDocs} documentos del expediente", '#expediente'];
            }
        }

        return $f;
    }
}
