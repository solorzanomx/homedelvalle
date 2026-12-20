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
        'note' => 'Nota', 'call' => 'Llamada', 'llamada' => 'Llamada agendada', 'visit' => 'Visita', 'meeting' => 'Reunión', 'whatsapp' => 'WhatsApp',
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
        if ($labels->isEmpty() && isset(Client::FUENTES_TERCERO[$client->lead_source])) {
            $labels->push(Client::FUENTES_TERCERO[$client->lead_source]);   // obligado / co-arrendatario sin trato vigente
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
        return self::tratosDe([$client->id])->get($client->id, collect());
    }

    /** Lo mismo para varios clientes a la vez (lista de clientes): [client_id => Collection de tratos]. */
    public static function tratosDe(array $ids, bool $soloActivos = false): Collection
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $porCliente = collect($ids)->mapWithKeys(fn ($id) => [$id => collect()]);
        if (! $ids) {
            return $porCliente;
        }

        $ops = Operation::with(['property:id,title,address,colony'])
            ->where(fn ($q) => $q->whereIn('client_id', $ids)->orWhereIn('secondary_client_id', $ids))
            ->when($soloActivos, fn ($q) => $q->where('status', 'active'))
            ->latest('updated_at')->get();

        foreach ($ops as $op) {
            foreach (array_unique(array_filter([$op->client_id, $op->secondary_client_id])) as $cid) {
                if (! $porCliente->has($cid)) {
                    continue;
                }
                $secundario = $cid === $op->secondary_client_id && $cid !== $op->client_id;
                $rol = $secundario
                    ? ($op->type === 'renta' ? 'Inquilino' : 'Comprador')
                    : match ($op->type) {
                        'captacion', 'renta' => 'Propietario',
                        'venta' => 'Vendedor',
                        'comprador' => 'Comprador',
                        'inquilino' => 'Inquilino',
                        default => null,
                    };
                $porCliente[$cid]->push([
                    'tipo' => self::TIPO_TRATO[$op->type] ?? ucfirst($op->type),
                    'rol' => $rol,
                    'etapa' => $op->stage_label,
                    'color' => Operation::STAGE_COLORS[$op->stage] ?? '#94a3b8',
                    'inmueble' => self::inmueble($op->property),
                    'activo' => $op->status === 'active',
                    'estado' => self::estado($op->status),
                    'fecha' => $op->updated_at,
                    'url' => route('operations.show', $op),
                ]);
            }
        }

        $opIds = $ops->pluck('id');
        $rentas = RentalProcess::with('property:id,title,address,colony')
            ->where(fn ($q) => $q->whereIn('owner_client_id', $ids)
                ->orWhereIn('tenant_client_id', $ids)
                ->orWhereIn('co_tenant_client_id', $ids)
                ->orWhereIn('obligado_client_id', $ids))
            ->where(fn ($q) => $q->whereNull('operation_id')->orWhereNotIn('operation_id', $opIds))
            ->when($soloActivos, fn ($q) => $q->where('status', 'active'))
            ->latest('updated_at')->get();

        foreach ($rentas as $r) {
            foreach (array_unique(array_filter([$r->owner_client_id, $r->tenant_client_id, $r->co_tenant_client_id, $r->obligado_client_id])) as $cid) {
                if (! $porCliente->has($cid)) {
                    continue;
                }
                $porCliente[$cid]->push([
                    'tipo' => 'Renta',
                    'rol' => match ($cid) {
                        $r->owner_client_id => 'Propietario',
                        $r->tenant_client_id => 'Inquilino',
                        $r->co_tenant_client_id => 'Co-arrendatario',
                        default => 'Obligado solidario',
                    },
                    'etapa' => $r->stage_label,
                    'color' => $r->stage_color,
                    'inmueble' => self::inmueble($r->property),
                    'activo' => $r->status === 'active',
                    'estado' => self::estado($r->status),
                    'fecha' => $r->updated_at,
                    'url' => route('rentals.show', $r),
                ]);
            }
        }

        return $porCliente->map(fn ($t) => $t
            ->sortBy(fn ($x) => [$x['activo'] ? 0 : 1, -($x['fecha']?->timestamp ?? 0)])
            ->values());
    }

    /**
     * Resumen por cliente para la LISTA (una página): qué es, trato activo, último contacto, próxima
     * acción y responsable, con 6 consultas en total (no por cliente). [client_id => array]
     */
    public static function paraLista(Collection $clients): array
    {
        $ids = $clients->pluck('id')->all();
        if (! $ids) {
            return [];
        }
        $tratos = self::tratosDe($ids, true);
        $inter = \App\Models\Interaction::with('property:id,title,address,colony')->whereIn('client_id', $ids)
            ->get(['id', 'client_id', 'type', 'created_at', 'scheduled_at', 'confirmed_at', 'reschedule_requested_at', 'property_id'])
            ->groupBy('client_id');
        $emails = \App\Models\ClientEmail::whereIn('client_id', $ids)->get(['client_id', 'status', 'created_at'])->groupBy('client_id');
        $msgs = \App\Models\Message::whereIn('client_id', $ids)->whereNotNull('user_id')
            ->get(['client_id', 'user_id', 'status', 'channel', 'created_at'])->groupBy('client_id');
        $tareas = \App\Models\Task::whereIn('client_id', $ids)->where('status', '!=', 'completed')
            ->orderByRaw('due_date is null')->orderBy('due_date')->get()->groupBy('client_id');

        $out = [];
        foreach ($clients as $c) {
            $i = $inter->get($c->id, collect());
            $t = $tratos->get($c->id, collect());
            $tar = self::mapearTareas($tareas->get($c->id, collect()));
            $vis = self::visitasProximas($i);
            $out[$c->id] = [
                'que_es' => self::queEs($c, $t),
                'trato' => $t->first(),
                'tratos' => $t->count(),
                'ultimo_contacto' => self::ultimoContacto($i, $emails->get($c->id, collect()), $msgs->get($c->id, collect())),
                'proxima' => self::proxima($tar, $vis),
                'pendientes' => $tar->count() + $vis->count(),
                'responsable' => $c->assignedUser?->name ?? $c->broker?->name,
            ];
        }

        return $out;
    }

    /** Último contacto hecho por una persona del equipo (interacción, correo manual o mensaje con autor). */
    public static function ultimoContacto(Collection $interactions, Collection $emails, Collection $messages): ?array
    {
        $candidatos = collect()
            // Una llamada AGENDADA no es contactar (su resultado sí entra)
            ->concat($interactions->where('type', '!=', 'llamada')->map(fn ($i) => ['fecha' => $i->created_at, 'canal' => self::CANAL[$i->type] ?? ucfirst((string) $i->type)]))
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
        return self::mapearTareas($client->tasks()->where('status', '!=', 'completed')
            ->orderByRaw('due_date is null')->orderBy('due_date')->orderByDesc('id')
            ->limit(10)->get());
    }

    public static function mapearTareas(Collection $tasks): Collection
    {
        return $tasks->map(fn ($t) => [
            'id' => $t->id,
            'titulo' => $t->title,
            'fecha' => $t->due_date,
            'vencida' => $t->due_date && $t->due_date->lt(today()),
            'hoy' => $t->due_date && $t->due_date->isToday(),
            'prioridad' => $t->priority,
        ])->values();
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

    /** Estado de un inmueble del cliente (pestaña Propiedades). [etiqueta, color] */
    public const ESTADO_INMUEBLE = [
        'captacion' => ['En captación', '#7c3aed'], 'available' => ['Publicada', '#16a34a'],
        'reserved' => ['Reservada', '#d97706'], 'sold' => ['Vendida', '#dc2626'], 'rented' => ['Rentada', '#7c3aed'],
        'inactive' => ['Borrador (captación sin completar)', '#64748b'], 'archived' => ['Archivada', '#64748b'], 'draft' => ['Borrador', '#92400e'],
    ];

    /** Etapas de Deal (mismas de DealController) en español. */
    public const ETAPA_INTERES = [
        'lead' => 'Interesado', 'contact' => 'En contacto', 'visit' => 'Visitó', 'negotiation' => 'Negociando',
        'offer' => 'Ofertó', 'closing' => 'Cerrando', 'won' => 'Ganado', 'lost' => 'Perdido',
    ];

    public static function estadoInmueble(?string $status): array
    {
        return self::ESTADO_INMUEBLE[$status] ?? [ucfirst((string) $status) ?: '—', '#64748b'];
    }

    /**
     * Qué documentos tiene y cuáles le faltan, según lo que es el cliente. Solo lo que se le pide AL
     * CLIENTE (identidad, estado civil, empresa) y, si vende/renta su inmueble, los básicos del inmueble.
     * El expediente completo del inquilino vive en su renta (TenantDocumentRows), no aquí.
     * Cada fila: [label, estado: ok|revision|rechazado|falta].
     */
    public static function documentos(Client $client, Collection $docs, Collection $ownedProperties): array
    {
        $intereses = $client->interest_types ?? [];
        $esDueno = $ownedProperties->isNotEmpty() || array_intersect($intereses, ['venta', 'renta_propietario']);
        $esInquilino = in_array('renta_inquilino', $intereses, true);
        if (! $esDueno && ! $esInquilino && ! in_array('compra', $intereses, true)) {
            return [];
        }

        $req = [
            'Identificación oficial' => ['identificacion', 'identificacion_oficial', 'ine_frente', 'ine_ambas', 'pasaporte'],
            'CURP' => ['curp'],
            'Comprobante de domicilio' => ['comprobante_domicilio'],
        ];
        if ($esDueno) {
            $req['Constancia de situación fiscal'] = ['constancia_situacion_fiscal'];
            foreach (SellerDocumentChecklist::estadoCivilDocs($client->marital_status) as $k => $l) {
                $req[$l] = [$k];
            }
        }
        if ($client->is_company) {
            $req['Acta constitutiva'] = ['acta_constitutiva'];
            $req['Poder del representante'] = ['poder_representante_legal'];
        }

        $filas = ['persona' => self::marcar($req, $docs), 'inmueble' => []];
        if ($esDueno) {
            $filas['inmueble'] = self::marcar([
                'Escritura' => ['escritura'],
                'Predial' => ['predial'],
                'Boleta de agua' => ['agua'],
            ], $docs);
        }

        return $filas;
    }

    private static function marcar(array $req, Collection $docs): array
    {
        $out = [];
        foreach ($req as $label => $cats) {
            $mios = $docs->whereIn('category', $cats);
            $vivos = $mios->reject(fn ($d) => $d->status === 'rejected' || $d->captacion_status === 'rechazado');
            $estado = match (true) {
                $vivos->contains(fn ($d) => $d->status === 'verified' || $d->captacion_status === 'aprobado') => 'ok',
                $vivos->isNotEmpty() => 'revision',
                $mios->isNotEmpty() => 'rechazado',
                default => 'falta',
            };
            // Categoría con la que se sube desde la ficha (identificación: INE frente y vuelta; la IA acomoda si es otra cosa)
            $subir = in_array('ine_ambas', $cats, true) ? 'ine_ambas' : $cats[0];
            $out[] = ['label' => $label, 'estado' => $estado, 'categoria' => $subir];
        }

        return $out;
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
