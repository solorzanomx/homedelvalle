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

    /** Opciones de un toque del cuestionario (2026-12-05): lo que más le gustó / lo que le hizo dudar o le faltó. */
    public const GUSTO = ['luz' => 'La luz', 'ubicacion' => 'La ubicación', 'tamano' => 'El tamaño', 'distribucion' => 'La distribución',
        'acabados' => 'Los acabados', 'edificio' => 'El edificio', 'vista' => 'La vista', 'precio_ok' => 'El precio'];

    public const DUDA = ['precio' => 'El precio', 'arreglos' => 'Necesita arreglos', 'ruido' => 'El ruido', 'chico' => 'Muy chico',
        'distribucion_mal' => 'La distribución', 'zona' => 'La zona', 'estacionamiento' => 'El estacionamiento', 'luz_poca' => 'Poca luz'];

    public static function etiqueta(string $tag): string
    {
        return self::GUSTO[$tag] ?? self::DUDA[$tag] ?? $tag;
    }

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

        // Lo que más mencionan (opciones de un toque) y en cuánto lo verían bien (mediana)
        $tags = $opiniones->flatMap(fn ($v) => (array) ($v->feedback_tags ?? []))->countBy()->sortDesc();
        $sugeridos = $opiniones->pluck('price_suggested')->filter()->map(fn ($x) => (float) $x)->sort()->values();
        $mediana = $sugeridos->isEmpty() ? null : ($sugeridos->count() % 2 ? $sugeridos[intdiv($sugeridos->count(), 2)]
            : ($sugeridos[$sugeridos->count() / 2 - 1] + $sugeridos[$sugeridos->count() / 2]) / 2);

        return [
            'visitas' => $visitas->count(),
            'menciones' => $tags->map(fn ($n, $t) => ['tag' => $t, 'texto' => self::etiqueta($t), 'n' => $n, 'gusto' => isset(self::GUSTO[$t])])->values(),
            'precio_sugerido' => $mediana ? ['mediana' => $mediana, 'n' => $sugeridos->count()] : null,
            'en_visita' => $visitas->filter(fn ($v) => filled($v->comentario_visita))->values(),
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
