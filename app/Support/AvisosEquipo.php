<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Models\PushSubscription;
use App\Models\User;

/**
 * Los 4 avisos al teléfono del equipo (2026-12-04, docs/funcionalidades/seguimiento-movil.md). Ligas relativas (/m/…):
 * el aviso abre la app en su propio dominio.
 */
class AvisosEquipo
{
    /** Entró un lead (formularios del sitio, portales, cartas): a su responsable o, si no tiene, a todo el equipo. */
    public static function leadNuevo(FormSubmission $l): void
    {
        $a = $l->assigned_to ? User::find($l->assigned_to) : null;
        AvisosPush::enviar($a ? [$a] : AvisosPush::equipo(), 'lead_nuevo', '🆕 Nuevo lead: ' . SeguimientoMovil::nombre($l->full_name),
            LeadResumen::queQuiere($l) . ($a ? '' : ' · sin responsable'), route('movil.lead', $l, false));
    }

    public static function visitaConfirmada(Interaction $v): void
    {
        if ($v->user) {
            AvisosPush::enviar($v->user, 'visitas', '✅ ' . SeguimientoMovil::nombre($v->contactName()) . ' confirmó su visita',
                ucfirst($v->scheduled_at->locale('es')->isoFormat('dddd D [a las] h:mm a')) . ($v->property ? ' · ' . $v->property->title : ''), route('movil.visita', $v, false));
        }
    }

    public static function visitaReagendar(Interaction $v): void
    {
        if ($v->user) {
            AvisosPush::enviar($v->user, 'visitas', '🔁 ' . SeguimientoMovil::nombre($v->contactName()) . ' pidió cambiar la fecha',
                $v->reschedule_message ? '«' . \Illuminate\Support\Str::limit($v->reschedule_message, 90) . '»' : 'Escríbele para acordar otra fecha.', route('movil.visita', $v, false));
        }
    }

    public static function opinion(Interaction $v): void
    {
        if ($v->user) {
            $txt = collect([['liked' => '👍 le gustó', 'neutral' => '😐 regular', 'disliked' => '👎 no le gustó'][$v->visitor_reaction] ?? null,
                ['fair' => 'precio justo', 'negotiable' => 'precio negociable', 'high' => 'precio alto'][$v->price_perception] ?? null])->filter()->implode(' · ');
            AvisosPush::enviar($v->user, 'opiniones', '⭐ Opinión de ' . SeguimientoMovil::nombre($v->contactName()), $txt ?: 'Ya respondió el cuestionario de la visita.', route('movil.visita', $v, false));
        }
    }

    /** Resumen de la mañana a cada quien con avisos activos (y el número en el ícono). */
    public static function resumenManana(): int
    {
        $n = 0;
        foreach (User::whereIn('id', PushSubscription::distinct()->pluck('user_id'))->where('is_active', true)->get() as $u) {
            $items = SeguimientoMovil::hoy($u);
            if ($items->isEmpty()) {
                continue;
            }
            $visitas = $items->where('tipo', 'visita')->count();
            $personas = $items->count();
            $n += AvisosPush::enviar($u, 'resumen', '☀️ Buenos días', 'Hoy te ' . ($personas === 1 ? 'toca 1 persona' : "tocan {$personas} personas")
                . ($visitas ? " y {$visitas} " . ($visitas === 1 ? 'visita por confirmar' : 'visitas por confirmar') : '') . '.', route('movil.hoy', [], false), $personas, true);
        }

        return $n;
    }
}
