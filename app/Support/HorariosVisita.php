<?php

namespace App\Support;

use App\Models\Interaction;
use App\Models\Property;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Dos horarios concretos para proponer la visita (2026-12-04, docs/funcionalidades/ganchos-inmueble.md):
 * "¿te queda el jueves a las 5 pm o el sábado a las 11?" se contesta con una palabra; "cuando te convenga", no.
 * Uno entre semana por la tarde y uno de fin de semana por la mañana (o el siguiente hábil), en los próximos 6 días,
 * sin chocar (±90 min) con otra visita del asesor ni con otra visita al mismo inmueble.
 */
class HorariosVisita
{
    /** @return Collection<int, Carbon> */
    public static function sugeridos(?User $asesor = null, ?Property $inmueble = null, int $n = 2): Collection
    {
        $ocupadas = ! $asesor && ! $inmueble ? collect() : Interaction::where('type', 'visit')->whereBetween('scheduled_at', [now(), now()->addDays(7)])
            ->where(fn ($q) => $q->whereNull('outcome')->orWhereNotIn('outcome', ['cancelada', 'cancelled']))
            ->where(fn ($q) => $q->when($asesor, fn ($w) => $w->orWhere('user_id', $asesor->id))
                ->when($inmueble, fn ($w) => $w->orWhere('property_id', $inmueble->id)))
            ->pluck('scheduled_at');
        $libre = fn (Carbon $c) => $c->isFuture() && ! $ocupadas->contains(fn ($o) => abs($o->diffInMinutes($c, false)) < 90);

        $semana = collect();
        $finde = collect();
        for ($d = 1; $d <= 6; $d++) {
            $dia = now()->addDays($d)->startOfDay();
            $horas = match (true) {
                $dia->isSaturday() => ['11:00', '12:00', '10:00'],
                $dia->isSunday() => ['12:00'],
                default => ['17:00', '18:00', '11:00'],
            };
            foreach ($horas as $h) {
                $c = $dia->copy()->setTimeFromTimeString($h);
                if ($libre($c)) {
                    ($dia->isWeekend() ? $finde : $semana)->push($c);
                    break;
                }
            }
        }
        // El primero entre semana; el segundo de fin de semana si hay, si no el siguiente día hábil
        $out = collect([$semana->first(), $finde->first() ?? $semana->get(1)])->filter()->values();

        return $out->take($n)->sortBy(fn ($c) => $c->timestamp)->values();   // en orden de fecha
    }

    /** "el jueves 10 a las 5:00 pm" */
    public static function texto(Carbon $c): string
    {
        return 'el ' . $c->locale('es')->isoFormat('dddd D') . ' a las ' . $c->format('g:i') . ($c->hour < 12 ? ' am' : ' pm');
    }

    /** "el jueves 10 a las 5:00 pm o el sábado 12 a las 11:00 am" */
    public static function frase(?User $asesor = null, ?Property $inmueble = null): ?string
    {
        $h = self::sugeridos($asesor, $inmueble);

        return $h->isEmpty() ? null : $h->map(fn ($c) => self::texto($c))->implode(' o ');
    }
}
