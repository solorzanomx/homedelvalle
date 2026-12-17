<?php

namespace App\Support;

use App\Models\FormSubmission;
use Illuminate\Support\Collection;

/**
 * Ponerse al día con los leads sin atender (2026-12-09, docs/funcionalidades/rezago-leads.md).
 * «Sin atender» = abiertos (no perdidos, ganados ni convertidos), no repetidos, en estado nuevo y sin un solo intento.
 * Se agrupan por lo que toca hacer: fuera de Benito Juárez (se atienden igual desde 2026-12-14), sin zona (revisar), y dentro de BJ
 * por tipo de caso (ProtocoloLeads): casas/predios, departamentos, herencias, renta, quienes buscan, otros.
 * Dentro de cada grupo, primero los más recientes: son los que más contestan.
 */
class RezagoLeads
{
    public const GRUPOS = [
        'predios' => ['Casas y predios (BJ)', 'Visita de diagnóstico con 2 horarios; al dueño se le entrega el Paquete de entrega.'],
        'deptos' => ['Departamentos: vender o saber cuánto vale (BJ)', 'Opinión de valor gratuita y visita; a quien solo quiere saber, avisos del precio de su colonia.'],
        'herencias' => ['Herencias (BJ)', 'Llamada breve para explicarle su camino; nunca vender en el primer mensaje.'],
        'renta' => ['Quieren rentar su inmueble (BJ)', 'Propuesta de servicios de renta; los datos, cuando conteste.'],
        'buscan' => ['Buscan comprar o rentar / preguntan por un inmueble', '3 a 5 opciones en 72 horas, o la visita del inmueble que preguntó.'],
        'otros' => ['Otros (constructoras, consultas, asesores)', 'Entender qué necesita y llevarlo al caso correcto.'],
        'sin_zona' => ['Sin zona identificada', 'No dejó colonia: pregúntale dónde está su inmueble y luego sigue su caso.'],
        // 2026-12-14: también se captan fuera de BJ (Alejandro: «captar todos los inmuebles o negocios que se puedan»)
        'fuera' => ['Fuera de Benito Juárez', 'Atiéndelos igual: también captamos fuera de BJ. Mismo procedimiento de su caso; para predios, boleta predial (SEDUVI automático solo BJ por ahora).'],
    ];

    public static function query()
    {
        return FormSubmission::query()->whereNull('duplicate_of_id')->whereNull('client_id')
            ->whereNotIn('status', ['lost', 'won'])->where('status', 'new')->whereNull('last_attempt_at');
    }

    public static function grupo(FormSubmission $l): string
    {
        if ($l->zona === 'fuera') {
            return 'fuera';
        }
        $caso = ProtocoloLeads::caso($l);
        // Lo que se identifica por su caso no necesita zona (portales: el inmueble es nuestro; buscan: su zona es otra)
        if ($l->zona === null && ! in_array($caso, ['portal', 'comprador', 'arrendatario', 'b2b', 'broker'], true)) {
            return 'sin_zona';
        }

        return match ($caso) {
            'predio_vende', 'predio_analiza', 'predio_carta', 'predio_chico' => 'predios',
            'calculadora_valor', 'vendedor' => self::esCasa($l) ? 'predios' : 'deptos',
            'sucesion' => 'herencias',
            'propietario_renta' => 'renta',
            'comprador', 'arrendatario', 'portal' => 'buscan',
            default => 'otros',
        };
    }

    /** Venta tradicional de una CASA (no depto): va con los predios (puede valer más como terreno). */
    private static function esCasa(FormSubmission $l): bool
    {
        $t = mb_strtolower((string) ($l->property_type ?: ($l->payload['tipo_inmueble'] ?? $l->payload['tipo'] ?? '')));

        return str_contains($t, 'casa') || str_contains($t, 'house') || str_contains($t, 'terreno');
    }

    /** @return Collection<string, array{clave:string, nombre:string, accion:string, leads:Collection, mas_viejo:?int}> */
    public static function agrupados(): Collection
    {
        $leads = self::query()->latest()->get();

        return collect(self::GRUPOS)->map(function ($g, $clave) use ($leads) {
            $suyos = $leads->filter(fn ($l) => self::grupo($l) === $clave)->values();

            return ['clave' => $clave, 'nombre' => $g[0], 'accion' => $g[1], 'leads' => $suyos,
                'mas_viejo' => $suyos->isNotEmpty() ? (int) $suyos->min('created_at')->diffInDays(now()) : null];
        })->filter(fn ($g) => $g['leads']->isNotEmpty());
    }
}
