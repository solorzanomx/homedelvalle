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
        if (! AvisosPush::configurado() || ! self::esNuevoDeVerdad($l)) {
            return;
        }
        // Después de responder (o al terminar el comando que lo importó): la IA tarda unos segundos
        app()->terminating(function () use ($l) {
            $l = $l->fresh() ?? $l;
            $a = $l->assigned_to ? User::find($l->assigned_to) : null;
            $quienes = collect($a ? [$a] : AvisosPush::equipo())->filter(fn ($u) => AvisosPush::quiere($u, 'lead_nuevo'));
            if ($quienes->isEmpty() || ! PushSubscription::whereIn('user_id', $quienes->pluck('id'))->exists()) {
                return;
            }
            // Con responsable: la respuesta ya va escrita y firmada por esa persona → el aviso abre la pantalla para mandarla.
            // Sin responsable: abre el lead y la escribe al entrar, firmada por quien lo tome (?ia=1).
            $url = $a && self::prepararRespuesta($l, $a) ? route('movil.lead.responder', $l, false)
                : route('movil.lead', $l, false) . ($a ? '' : '?ia=1');
            AvisosPush::enviar($quienes, 'lead_nuevo', '🆕 Nuevo lead: ' . SeguimientoMovil::nombre($l->full_name),
                LeadResumen::queQuiere($l) . ($a ? ' · respuesta lista ✨' : ' · sin responsable'), $url, null, true);
        });
    }

    /** Nada de spam ni de solicitudes viejas que un importador trae tarde (EasyBroker trae historial). */
    public static function esNuevoDeVerdad(FormSubmission $l): bool
    {
        $p = $l->payload ?? [];
        if (($p['ai_rol'] ?? null) === 'spam' || $l->status === 'spam') {
            return false;
        }
        if (! empty($p['fecha_en_easybroker'])) {
            try {
                return \Carbon\Carbon::parse($p['fecha_en_easybroker'])->gte(now()->subHours(48));
            } catch (\Throwable) {
                return true;
            }
        }

        return true;
    }

    /** Escribe la respuesta con IA (la misma del botón ✨) para que el aviso abra el mensaje listo. */
    public static function prepararRespuesta(FormSubmission $l, User $asesor): bool
    {
        $p = $l->payload ?? [];
        if (! empty($p['ai_respuesta'])) {
            return true;
        }
        if (! LeadResumen::tel10($l->phone) && ! LeadResumen::correoReal($l->email)) {
            return false;
        }
        try {
            $ia = app(\App\Services\AILeadClassifierService::class);
            $texto = $ia->suggestReply($l, trim((string) $asesor->full_name) ?: null);
            if (! $texto) {
                return false;
            }
            $p = ($l->fresh() ?? $l)->payload ?? [];
            $p['ai_respuesta'] = $texto;
            $p['ai_situacion'] = $ia->ultimaSituacion ?? ($p['ai_situacion'] ?? null);
            FormSubmission::withoutEvents(fn () => $l->update(['payload' => $p]));

            return true;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Aviso lead: respuesta IA ' . $e->getMessage());

            return false;
        }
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
