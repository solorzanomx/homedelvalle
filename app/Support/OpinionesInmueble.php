<?php

namespace App\Support;

use App\Models\Interaction;
use App\Models\Property;
use Illuminate\Support\Collection;

/**
 * Lo que opinan quienes visitan un inmueble, junto (2026-12-05, docs/funcionalidades/visitas-opinion-y-promocion.md):
 * termómetro (gusto y precio), la frase para hablar con el dueño (la misma que él ve, PromocionInmueble), cada opinión
 * con su comentario, las visitas terminadas que aún no responden y la "señal de precio".
 */
class OpinionesInmueble
{
    public const REACCION = ['liked' => '👍 Le gustó', 'neutral' => '😐 Regular', 'disliked' => '👎 No le gustó'];

    public const PRECIO = ['fair' => 'justo', 'negotiable' => 'negociable', 'high' => 'alto'];

    /**
     * @return array{visitas: int, resumen: array, opiniones: Collection, pendientes: Collection, senal_precio: bool}
     */
    public static function para(Property $p): array
    {
        $visitas = Interaction::with(['client', 'formSubmission', 'user'])->where('property_id', $p->id)->where('type', 'visit')
            ->whereNotNull('scheduled_at')->where('scheduled_at', '<=', now())
            ->where(fn ($q) => $q->whereNull('outcome')->orWhereNotIn('outcome', ['cancelada', 'cancelled', 'no_asistio']))
            ->orderByDesc('scheduled_at')->get();
        $opiniones = $visitas->whereNotNull('feedback_submitted_at')->sortByDesc('feedback_submitted_at')->values();
        // Ya pasaron (últimos 30 días) y no han contestado el cuestionario
        $pendientes = $visitas->whereNull('feedback_submitted_at')->filter(fn ($v) => $v->scheduled_at->gte(now()->subDays(30)))->values();
        // Señal de precio: al menos 2 de las últimas 3 opiniones con precio dicen "alto"
        $ultimas = $opiniones->whereNotNull('price_perception')->take(3);

        return [
            'visitas' => $visitas->count(),
            'resumen' => PromocionInmueble::opiniones($visitas),
            'opiniones' => $opiniones,
            'pendientes' => $pendientes,
            'senal_precio' => $ultimas->count() >= 2 && $ultimas->where('price_perception', 'high')->count() >= 2,
        ];
    }

    /** "👍 3 · 😐 1 · 👎 0 — precio: alto 2 · negociable 1 · justo 1" */
    public static function termometro(array $r): string
    {
        $o = $r['resumen'];

        return "👍 {$o['gusto']} · 😐 {$o['neutral']} · 👎 {$o['no_gusto']} — precio: alto {$o['precio_alto']} · negociable {$o['precio_negociable']} · justo {$o['precio_justo']}";
    }
}
