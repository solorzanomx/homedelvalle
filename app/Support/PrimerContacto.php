<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Models\User;
use Carbon\Carbon;

/**
 * Lo que prometemos se cumple (2026-12-21, docs/funcionalidades/secuencias-predio.md). Los correos dicen «te contactamos en
 * menos de 24 horas» (y la carta, «hoy mismo»); el lead 386 llevaba 22 h sin que nadie le escribiera y el CRM no avisaba.
 *  - A las 2 horas HÁBILES sin primer intento: aviso al celular del responsable (o al equipo).
 *  - A las 24 horas hábiles: segundo aviso, «🚨 ya pasó lo que le prometimos».
 * Horario hábil: lunes a viernes 9:00–19:00, sábado 9:00–14:00 (hora de la CDMX). Cada aviso una sola vez por lead.
 */
class PrimerContacto
{
    public const HORARIO = [1 => [9, 19], 2 => [9, 19], 3 => [9, 19], 4 => [9, 19], 5 => [9, 19], 6 => [9, 14]];

    /** Minutos hábiles entre dos momentos. */
    public static function minutosHabiles(Carbon $desde, Carbon $hasta): int
    {
        $desde = $desde->copy()->setTimezone(config('app.timezone'));
        $hasta = $hasta->copy()->setTimezone(config('app.timezone'));
        $min = 0;
        for ($d = $desde->copy()->startOfDay(); $d->lte($hasta) && $min < 60 * 24 * 7; $d->addDay()) {
            [$a, $b] = self::HORARIO[$d->dayOfWeekIso] ?? [null, null];
            if ($a === null) {
                continue;
            }
            $ini = $d->copy()->setTime($a, 0)->max($desde);
            $fin = $d->copy()->setTime($b, 0)->min($hasta);
            if ($fin->gt($ini)) {
                $min += (int) $ini->diffInMinutes($fin);
            }
        }

        return $min;
    }

    /** Leads abiertos de los últimos 7 días a los que nadie les ha escrito. */
    public static function pendientes()
    {
        return FormSubmission::where('created_at', '>=', now()->subDays(7))
            ->whereNull('contacted_at')->whereNull('last_attempt_at')->whereNull('responded_at')
            ->whereNull('duplicate_of_id')->whereNull('client_id')
            ->where(fn ($q) => $q->whereNull('status')->orWhereNotIn('status', ['lost', 'won']))
            ->get();
    }

    /** @return int avisos enviados */
    public static function avisar(?Carbon $ahora = null): int
    {
        $ahora ??= now();
        $n = 0;
        foreach (self::pendientes() as $l) {
            $h = self::minutosHabiles($l->created_at, $ahora) / 60;
            $p = (array) $l->payload;
            $nivel = match (true) {
                $h >= 24 && empty($p['aviso_24h_at']) => '24h',
                $h >= 2 && empty($p['aviso_2h_at']) && $h < 24 => '2h',
                default => null,
            };
            if (! $nivel) {
                continue;
            }
            $p['aviso_' . $nivel . '_at'] = $ahora->toDateTimeString();
            if ($nivel === '24h') {
                $p['aviso_2h_at'] ??= $ahora->toDateTimeString();
            }
            FormSubmission::withoutEvents(fn () => $l->update(['payload' => $p]));
            $nombre = SeguimientoMovil::nombre(LeadSituacion::nombreReal($l) ?? 'Lead');
            $que = LeadResumen::queQuiere($l);
            $resp = LeadNutricion::responsableId($l);
            $u = $resp ? User::find($resp) : null;
            if (AvisosPush::configurado()) {
                rescue(fn () => AvisosPush::enviar($u ? [$u] : AvisosPush::equipo(), 'lead_nuevo',
                    $nivel === '24h' ? "🚨 {$nombre}: 24 h sin contacto" : "⏰ {$nombre} espera tu llamada",
                    ($nivel === '24h' ? 'Le prometimos contactarlo en menos de 24 h. ' : 'Llegó hace 2 h hábiles y nadie le ha escrito. ') . $que,
                    route('movil.lead', $l, false), null, true), null, true);
            }
            $n++;
        }

        return $n;
    }

    /** Para la ficha y las listas: «⏰ 5 h hábiles sin contacto». null si ya se le escribió. */
    public static function espera(FormSubmission $l): ?array
    {
        if ($l->contacted_at || $l->last_attempt_at || $l->responded_at || $l->client_id || in_array($l->status, ['lost', 'won'], true) || $l->created_at?->lt(now()->subDays(7))) {
            return null;
        }
        $h = intdiv(self::minutosHabiles($l->created_at, now()), 60);

        return ['horas' => $h, 'nivel' => $h >= 24 ? 'rojo' : ($h >= 2 ? 'ambar' : 'ok')];
    }
}
