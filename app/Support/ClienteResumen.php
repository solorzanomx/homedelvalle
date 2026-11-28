<?php

namespace App\Support;

use App\Models\Client;
use App\Models\Operation;
use App\Models\RentalProcess;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * "En qué va y qué sigue" de un cliente, para la ficha (clients/show).
 * docs/funcionalidades/ficha-cliente-resumen.md
 *
 * Junta lo que antes no se veía en la ficha: sus tratos (Operation como cliente principal o
 * secundario + RentalProcess sin Operation), sus tareas abiertas, sus visitas próximas, el último
 * contacto HUMANO (no automatizaciones) y la próxima acción. Solo lee; no cambia nada.
 */
class ClienteResumen
{
    public const INTERES = [
        'venta' => 'Vende',
        'compra' => 'Compra',
        'renta_propietario' => 'Renta su inmueble',
        'renta_inquilino' => 'Busca rentar',
    ];

    /** property_type de clientes: el form guarda 'house'… pero hay datos viejos en español. */
    public const TIPO_INMUEBLE = [
        'house' => 'Casa', 'casa' => 'Casa',
        'apartment' => 'Departamento', 'departamento' => 'Departamento', 'depto' => 'Departamento',
        'condo' => 'Condominio', 'condominio' => 'Condominio',
        'land' => 'Terreno', 'terreno' => 'Terreno',
    ];

    public const URGENCIA = [
        'inmediata' => 'Inmediata', '1_3_meses' => '1 a 3 meses', '3_6_meses' => '3 a 6 meses', 'sin_prisa' => 'Sin prisa',
    ];

    private const TIPO_TRATO = [
        'venta' => 'Venta', 'renta' => 'Renta', 'captacion' => 'Captación', 'comprador' => 'Compra', 'inquilino' => 'Busca rentar',
    ];

    public const PRIORIDAD = ['alta' => 'Prioridad alta', 'media' => 'Prioridad media', 'baja' => 'Prioridad baja'];

    private const CANAL = [
        'note' => 'Nota', 'call' => 'Llamada', 'visit' => 'Visita', 'meeting' => 'Reunión', 'whatsapp' => 'WhatsApp',
        'email' => 'Correo', 'presentation_email' => 'Presentación por correo',
        'presentation_whatsapp' => 'Presentación por WhatsApp', 'valuation' => 'Opinión de valor',
    ];

    public static function para(Client $client, Collection $interactions, Collection $emails, Collection $messages): array
    {
        $tratos = self::tratos($client);
        $tareas = self::tareas($client);
        $visitas = self::visitasProximas($interactions);

        return [
            'que_es' => self::queEs($client, $tratos),
            'responsable' => $client->assignedUser?->name ?? $client->broker?->name,
            'tratos' => $tratos,
            'tratos_activos' => $tratos->where('activo', true)->values(),
            'ultimo_contacto' => self::ultimoContacto($interactions, $emails, $messages),
            'tareas' => $tareas,
            'visitas' => $visitas,
            'proxima' => self::proxima($tareas, $visitas),
        ];
    }

    /** "Vende · Busca rentar" (lo que marcó) o el client_type derivado si no hay intereses. */
    public static function queEs(Client $client, ?Collection $tratos = null): string
    {
        $labels = collect($client->interest_types ?? [])->map(fn ($t) => self::INTERES[$t] ?? null)->filter()->unique();
        if ($labels->isEmpty() && $client->client_type) {
            $labels->push(Client::CLIENT_TYPES[$client->client_type] ?? null);
        }
        if ($labels->isEmpty() && $tratos) {
            // Sin intereses marcados: lo que es en sus tratos (activos primero).
            $labels = $tratos->pluck('rol')->filter()->unique()->take(2)->values();
        }
        if ($client->is_company) {
            $labels->prepend('Empresa');
        }

        return $labels->filter()->implode(' · ') ?: 'Sin definir';
    }

    public static function tipoInmueble(?string $tipo): ?string
    {
        return $tipo ? (self::TIPO_INMUEBLE[mb_strtolower(trim($tipo))] ?? ucfirst($tipo)) : null;
    }

    public static function presupuesto($min, $max): ?string
    {
        $f = fn ($v) => '$' . number_format((float) $v, 0);
        $min = (float) $min > 0 ? $min : null;
        $max = (float) $max > 0 ? $max : null;

        return match (true) {
            $min && $max => $f($min) . ' – ' . $f($max),
            (bool) $max => 'Hasta ' . $f($max),
            (bool) $min => 'Desde ' . $f($min),
            default => null,
        };
    }

    /**
     * Tratos del cliente: Operation donde es el principal (dueño/comprador/inquilino según tipo) o el
     * secundario (comprador de una venta / inquilino de una renta), y RentalProcess que no cuelgan de
     * una de esas Operation. Activos primero.
     */
    public static function tratos(Client $client): Collection
    {
        $ops = Operation::with(['property:id,title,address,colony', 'rentalProcess:id,operation_id'])
            ->where(fn ($q) => $q->where('client_id', $client->id)->orWhere('secondary_client_id', $client->id))
            ->latest('updated_at')->get();

        $tratos = $ops->map(function (Operation $op) use ($client) {
            $secundario = $op->secondary_client_id === $client->id && $op->client_id !== $client->id;
            $rol = $secundario
                ? ($op->type === 'renta' ? 'Inquilino' : 'Comprador')
                : match ($op->type) {
                    'captacion', 'renta' => 'Propietario',
                    'venta' => 'Vendedor',
                    'comprador' => 'Comprador',
                    'inquilino' => 'Inquilino',
                    default => null,
                };

            return [
                'tipo' => self::TIPO_TRATO[$op->type] ?? ucfirst($op->type),
                'rol' => $rol,
                'etapa' => $op->stage_label,
                'color' => Operation::STAGE_COLORS[$op->stage] ?? '#94a3b8',
                'inmueble' => self::inmueble($op->property),
                'activo' => $op->status === 'active',
                'estado' => self::estado($op->status),
                'fecha' => $op->updated_at,
                'url' => route('operations.show', $op),
            ];
        });

        $opIds = $ops->pluck('id');
        $rentas = RentalProcess::with('property:id,title,address,colony')
            ->where(fn ($q) => $q->where('owner_client_id', $client->id)
                ->orWhere('tenant_client_id', $client->id)
                ->orWhere('co_tenant_client_id', $client->id))
            ->where(fn ($q) => $q->whereNull('operation_id')->orWhereNotIn('operation_id', $opIds))
            ->latest('updated_at')->get()
            ->map(fn (RentalProcess $r) => [
                'tipo' => 'Renta',
                'rol' => $r->owner_client_id === $client->id ? 'Propietario' : ($r->co_tenant_client_id === $client->id ? 'Co-arrendatario' : 'Inquilino'),
                'etapa' => $r->stage_label,
                'color' => $r->stage_color,
                'inmueble' => self::inmueble($r->property),
                'activo' => $r->status === 'active',
                'estado' => self::estado($r->status),
                'fecha' => $r->updated_at,
                'url' => route('rentals.show', $r),
            ]);

        return $tratos->concat($rentas)
            ->sortBy(fn ($t) => [$t['activo'] ? 0 : 1, -($t['fecha']?->timestamp ?? 0)])
            ->values();
    }

    /** Último contacto hecho por una persona del equipo (interacción, correo manual o mensaje con autor). */
    public static function ultimoContacto(Collection $interactions, Collection $emails, Collection $messages): ?array
    {
        $candidatos = collect()
            ->concat($interactions->map(fn ($i) => ['fecha' => $i->created_at, 'canal' => self::CANAL[$i->type] ?? ucfirst((string) $i->type)]))
            ->concat($emails->where('status', '!=', 'failed')->map(fn ($e) => ['fecha' => $e->created_at, 'canal' => 'Correo']))
            ->concat($messages->whereNotNull('user_id')->whereNotIn('status', ['failed', 'skipped', 'queued'])
                ->map(fn ($m) => ['fecha' => $m->created_at, 'canal' => $m->channel === 'whatsapp' ? 'WhatsApp' : 'Correo']))
            ->filter(fn ($c) => $c['fecha'] !== null);

        $u = $candidatos->sortByDesc(fn ($c) => $c['fecha']->timestamp)->first();
        if (! $u) {
            return null;
        }
        $dias = (int) $u['fecha']->copy()->startOfDay()->diffInDays(now()->startOfDay());

        return $u + [
            'dias' => $dias,
            'texto' => $dias === 0 ? 'Hoy' : ($dias === 1 ? 'Ayer' : "Hace {$dias} días"),
            'nivel' => $dias <= 7 ? 'ok' : ($dias <= 21 ? 'atento' : 'frio'),
        ];
    }

    public static function tareas(Client $client): Collection
    {
        return $client->tasks()->where('status', '!=', 'completed')
            ->orderByRaw('due_date is null')->orderBy('due_date')->orderByDesc('id')
            ->limit(10)->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'titulo' => $t->title,
                'fecha' => $t->due_date,
                'vencida' => $t->due_date && $t->due_date->lt(today()),
                'hoy' => $t->due_date && $t->due_date->isToday(),
                'prioridad' => $t->priority,
            ]);
    }

    public static function visitasProximas(Collection $interactions): Collection
    {
        return $interactions
            ->filter(fn ($i) => $i->type === 'visit' && $i->scheduled_at && $i->scheduled_at->gte(now()->startOfDay()))
            ->sortBy(fn ($i) => $i->scheduled_at->timestamp)
            ->values()
            ->map(fn ($i) => [
                'fecha' => $i->scheduled_at,
                'inmueble' => $i->property ? self::inmueble($i->property) : null,
                'confirmada' => (bool) $i->confirmed_at,
                'reagendar' => (bool) $i->reschedule_requested_at && ! $i->confirmed_at,
            ]);
    }

    /** Lo primero que toca: la tarea vencida o más próxima, o la visita más cercana. */
    public static function proxima(Collection $tareas, Collection $visitas): ?array
    {
        $opciones = collect();
        if ($t = $tareas->first()) {
            $opciones->push(['texto' => $t['titulo'], 'fecha' => $t['fecha'], 'tipo' => 'Tarea', 'alerta' => $t['vencida']]);
        }
        if ($v = $visitas->first()) {
            $opciones->push(['texto' => 'Visita' . ($v['inmueble'] ? ' · ' . $v['inmueble'] : ''), 'fecha' => $v['fecha'], 'tipo' => 'Visita',
                'alerta' => ! $v['confirmada'] && $v['fecha']->lt(now()->addDay())]);
        }

        // Sin fecha va al final; vencidas primero.
        return $opciones->sortBy(fn ($o) => $o['fecha'] ? Carbon::parse($o['fecha'])->timestamp : PHP_INT_MAX)->first();
    }

    private static function inmueble($p): ?string
    {
        if (! $p) {
            return null;
        }

        return trim(($p->address ?: $p->title) . ($p->colony ? ', ' . $p->colony : '')) ?: null;
    }

    private static function estado(?string $status): string
    {
        return match ($status) {
            'active' => 'Activo', 'completed' => 'Cerrado', 'cancelled' => 'Cancelado', 'closed' => 'Cerrado',
            default => ucfirst((string) $status),
        };
    }
}
