<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Models\Property;
use App\Models\PropertySendRecipient;
use Carbon\Carbon;

/**
 * La promoción de un inmueble en un solo embudo (2026-12-03, docs/funcionalidades/visitas-opinion-y-promocion.md):
 * cuánta gente lo vio (sitio + portales), cuántos preguntaron, a cuántos interesados se lo mandamos, visitas y qué
 * opinan. Lo ve el dueño en Mi Inmueble y en su resumen semanal. Los portales externos sin API (Inmuebles24) cuentan
 * solo si el asesor sube su reporte semanal.
 */
class PromocionInmueble
{
    /** @return array{desde: ?Carbon, exposicion: int, vistas_sitio: int, vistas_portales: int, vistas: int, contactos: int, enviado_a: int, visitas: int, opiniones: array} */
    public static function embudo(Property $p, ?Carbon $desde = null): array
    {
        $rep = $p->portalReports()->when($desde, fn ($q) => $q->where('week_start', '>=', $desde->copy()->startOfWeek()->toDateString()))->get();
        $vistasSitio = $p->views()->when($desde, fn ($q) => $q->where('viewed_at', '>=', $desde))->count();
        $leads = FormSubmission::query()
            ->where(fn ($q) => $q->where('payload->propiedad_local_id', $p->id)->orWhere('payload->propiedad_local_id', (string) $p->id))
            ->when($desde, fn ($q) => $q->where('created_at', '>=', $desde))->count();
        $visitas = Interaction::where('property_id', $p->id)->where('type', 'visit')->whereNotNull('scheduled_at')
            ->when($desde, fn ($q) => $q->where('scheduled_at', '>=', $desde))->where('scheduled_at', '<=', now())->get();

        return [
            'desde' => $desde,
            'exposicion' => (int) $rep->sum('exposicion'),
            'vistas_sitio' => $vistasSitio,
            'vistas_portales' => (int) $rep->sum('visualizaciones'),
            'vistas' => $vistasSitio + (int) $rep->sum('visualizaciones'),
            'contactos' => $leads + (int) $rep->sum('consultas_recibidas'),
            'enviado_a' => PropertySendRecipient::where('property_id', $p->id)->when($desde, fn ($q) => $q->where('created_at', '>=', $desde))->count(),
            'visitas' => $visitas->count(),
            'opiniones' => self::opiniones($visitas),
        ];
    }

    /** Resumen de opiniones + una frase para la conversación de precio (sensibilizar al dueño con datos, no con opiniones del asesor). */
    public static function opiniones($visitas): array
    {
        $con = $visitas->whereNotNull('feedback_submitted_at');
        $precio = $con->whereNotNull('price_perception');
        $n = $precio->count();
        $alto = $precio->where('price_perception', 'high')->count();
        $neg = $precio->where('price_perception', 'negotiable')->count();
        $frase = null;
        if ($n >= 3 && $alto / $n >= 0.5) {
            $frase = "{$alto} de {$n} personas que lo visitaron sienten el precio alto.";
        } elseif ($n >= 3 && ($alto + $neg) / $n >= 0.6) {
            $frase = ($alto + $neg) . " de {$n} visitantes esperan negociar el precio.";
        } elseif ($n >= 3) {
            $frase = ($n - $alto - $neg) . " de {$n} visitantes consideran justo el precio.";
        }

        return [
            'total' => $con->count(),
            'gusto' => $con->where('visitor_reaction', 'liked')->count(),
            'neutral' => $con->where('visitor_reaction', 'neutral')->count(),
            'no_gusto' => $con->where('visitor_reaction', 'disliked')->count(),
            'precio_alto' => $alto, 'precio_negociable' => $neg, 'precio_justo' => $precio->where('price_perception', 'fair')->count(),
            'frase' => $frase,
        ];
    }
}
