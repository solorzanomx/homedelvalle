<?php

namespace App\Support;

use App\Models\Commission;
use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Models\Operation;
use App\Models\PredioProspecto;
use App\Models\Property;
use App\Models\RentalProcess;
use App\Models\Transaction;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tablero del negocio — Fase 1 (2026-12-15, docs/funcionalidades/tablero-negocio.md).
 * Una sola pregunta por bloque: dinero, predios → constructoras, inventario y demanda. Cada cifra sale de la MISMA
 * pieza que su pantalla de detalle (RegistroComision, PropiedadLista, LeadResumen::aplicarBandeja, EmbudoCanales):
 * el tablero nunca dice algo distinto. Cada cifra trae su lista (drill-down) para abrirla.
 */
class TableroNegocio
{
    /** Probabilidad de cerrar según la etapa (para la comisión «en camino»). Conservadora; ajustar con historial en Fase 2. */
    public const PROB_VENTA = [
        'mejoras' => 0.10, 'fotos_video' => 0.10, 'carpeta_lista' => 0.10, 'publicacion' => 0.15, 'candidatos' => 0.25,
        'oferta_aceptada' => 0.60, 'investigacion' => 0.70, 'contrato' => 0.85, 'entrega' => 0.95,
    ];

    /** Un inmueble recién publicado no se marca «sin visitas» antes de estos días. */
    public const DIAS_ANTES_DE_PEDIR_VISITAS = 14;

    public const PROB_RENTA = ['publicacion' => 0.15, 'busqueda' => 0.30, 'investigacion' => 0.60, 'contrato' => 0.85];

    public static function meta(): ?float
    {
        return rescue(fn () => Schema::hasColumn('site_settings', 'meta_comision_anual')
            ? (DB::table('site_settings')->value('meta_comision_anual') ?: null) : null, null, false);
    }

    public static function dinero(): array
    {
        $anio = now()->year;
        $hdv = Commission::with(['operation.property', 'rentalProcess.property', 'transaction'])->whereNull('broker_id')->get();
        $fecha = fn ($c) => \Carbon\Carbon::parse($c->paid_at ?? $c->transaction?->date ?? $c->created_at);
        $cobradas = $hdv->where('status', 'paid')->filter(fn ($c) => $fecha($c)->year === $anio);
        $porCobrar = $hdv->whereIn('status', ['pending', 'approved']);

        $camino = collect();
        foreach (Operation::with('property')->where('type', 'venta')->where('status', 'active')->whereIn('stage', array_keys(self::PROB_VENTA))->get() as $op) {
            $com = (float) ($op->commission_amount ?: (float) $op->amount * 0.05);
            if ($com > 0) {
                $camino->push(['nombre' => $op->property?->title ?? "Venta #{$op->id}", 'etapa' => Operation::STAGES[$op->stage] ?? $op->stage,
                    'comision' => $com, 'prob' => self::PROB_VENTA[$op->stage], 'url' => route('operations.show', $op), 'tipo' => 'venta']);
            }
        }
        foreach (RentalProcess::with('property')->whereIn('stage', array_keys(self::PROB_RENTA))->where(fn ($q) => $q->whereNull('status')->orWhereNotIn('status', ['cancelled', 'cancelado']))->get() as $r) {
            $com = (float) ($r->commission_amount ?: $r->monthly_rent);
            if ($com > 0) {
                $camino->push(['nombre' => $r->property?->title ?? "Renta #{$r->id}", 'etapa' => RentalProcess::STAGES[$r->stage] ?? $r->stage,
                    'comision' => $com, 'prob' => self::PROB_RENTA[$r->stage], 'url' => route('rentals.show', $r), 'tipo' => 'renta']);
            }
        }
        $camino = $camino->map(fn ($x) => $x + ['ponderada' => round($x['comision'] * $x['prob'])])->sortByDesc('ponderada')->values();

        $meta = self::meta();
        $cobrado = (float) $cobradas->sum('amount');
        $diasAnio = now()->isLeapYear() ? 366 : 365;
        $esperadoHoy = $meta ? $meta * now()->dayOfYear / $diasAnio : null;
        $gastosMes = (float) Transaction::where('type', 'expense')->whereYear('date', $anio)->whereMonth('date', now()->month)->sum('amount');

        // Cobrado por mes del año (para la curva acumulada de la franja de arriba)
        $porMes = array_fill(1, 12, 0.0);
        foreach ($cobradas as $c) {
            $porMes[$fecha($c)->month] += (float) $c->amount;
        }

        return [
            'anio' => $anio,
            'por_mes' => array_values($porMes),
            'cobrado' => $cobrado,
            'cobradas' => $cobradas->sortByDesc(fn ($c) => $fecha($c)->timestamp)->values()->map(fn ($c) => [
                'nombre' => ($c->rental_process_id ? $c->rentalProcess?->property?->title : $c->operation?->property?->title) ?? 'Comisión',
                'tipo' => $c->rental_process_id ? 'renta' : 'venta', 'monto' => (float) $c->amount, 'fecha' => $fecha($c)]),
            'por_cobrar' => (float) $porCobrar->sum('amount'),
            'n_por_cobrar' => $porCobrar->count(),
            'camino' => $camino,
            'camino_total' => (float) $camino->sum('ponderada'),
            'camino_bruto' => (float) $camino->sum('comision'),
            'meta' => $meta,
            'avance' => $meta ? min(100, round($cobrado / $meta * 100)) : null,
            'ritmo' => $meta ? $cobrado - $esperadoHoy : null,   // + adelante, − atrás
            'falta' => $meta ? max(0, $meta - $cobrado) : null,
            'gastos_mes' => $gastosMes,
            'honorarios' => self::honorariosLegales(),
            'ventas_sin_comision' => Operation::where('type', 'venta')->where('status', 'completed')->whereNull('commission_amount')->count(),
        ];
    }

    /**
     * Predios → constructoras con sus DOS puntas (2026-12-23): los dueños de predio (cartas + los que llegan por el sitio:
     * Analiza tu predio y Vende a desarrolladora, del mismo embudo de dueños) y las constructoras que compran (criterios
     * por escrito y fichas técnicas mandadas).
     */
    public static function predios(?array $duenos = null): array
    {
        if (! Schema::hasTable('predio_prospectos')) {
            return [];
        }
        $q = fn () => PredioProspecto::query();
        $sitio = collect($duenos['filas'] ?? [])->filter(fn ($f) => in_array($f['canal'], ['vende_desarrolladora', 'analiza_predio'], true));

        return [
            'sitio' => ['leads' => $sitio->sum('leads'), 'contesto' => $sitio->sum('contesto'), 'cita' => $sitio->sum('cita'),
                'exclusiva' => $sitio->sum('exclusiva')],
            'constructoras' => self::constructoras(),
            'con_carta' => $q()->where('cartas_enviadas', '>', 0)->count(),
            'cartas' => (int) $q()->sum('cartas_enviadas'),
            'respondieron' => $q()->whereNotNull('respondio_at')->count(),
            'interesados' => $q()->whereIn('estado', ['interesado', 'visita', 'entrega', 'captado'])->count(),
            'visita' => $q()->whereIn('estado', ['visita', 'entrega', 'captado'])->count(),
            'captados' => $q()->where('estado', 'captado')->count(),
            'ultimos' => $q()->whereNotNull('respondio_at')->latest('respondio_at')->limit(6)->get(),
        ];
    }

    public static function inventario(): array
    {
        $props = Property::with(['marketColonia', 'photos'])->where('status', 'available')->get();
        // «Sin visitas» (2026-12-23): ninguna visita (no cancelada) en 30 días, y solo si lleva 14+ días publicado. Antes
        // contaba 14 días fijos y un inmueble publicado hace 5 días salía en ámbar.
        $visitas = Interaction::where('type', 'visit')->where('scheduled_at', '>=', now()->subDays(30))->whereIn('property_id', $props->pluck('id'))
            ->where(fn ($q) => $q->whereNull('outcome')->orWhereNotIn('outcome', ['cancelada', 'cancelled']))
            ->distinct()->pluck('property_id')->flip();
        $filas = $props->map(function (Property $p) use ($visitas) {
            $dias = PropiedadLista::dias($p);

            return ['p' => $p, 'dias' => $dias, 'mercado' => rescue(fn () => PropiedadLista::mercado($p), null, false),
                'renta' => in_array($p->operation_type, ['rental', 'temporary_rental'], true),
                'sin_visitas' => ! isset($visitas[$p->id]) && ($dias === null || $dias >= self::DIAS_ANTES_DE_PEDIR_VISITAS)];
        });

        // Semáforo por inmueble: rojo = viejo Y caro; ámbar = >45 días, sin visitas o caro; verde = en rango y con visitas
        $filas = $filas->map(function ($f) {
            $caro = ($f['mercado']['texto'] ?? null) === 'Arriba del mercado';
            $dias = $f['dias'] ?? 0;
            $f['color'] = ($dias > 60 && $caro) ? 'rojo' : (($dias > 45 || $f['sin_visitas'] || $caro) ? 'ambar' : 'verde');

            return $f;
        });

        return [
            'filas' => $filas->sortBy(fn ($f) => [['rojo' => 0, 'ambar' => 1, 'verde' => 2][$f['color']], -($f['dias'] ?? 0)])->values(),
            'total' => $filas->count(),
            'venta' => $filas->where('renta', false)->count(),
            'renta' => $filas->where('renta', true)->count(),
            'viejas' => $filas->filter(fn ($f) => ($f['dias'] ?? 0) > 60)->sortByDesc('dias')->values(),
            'caras' => $filas->filter(fn ($f) => ($f['mercado']['texto'] ?? null) === 'Arriba del mercado')->values(),
            'sin_visitas' => $filas->where('sin_visitas', true)->sortByDesc('dias')->values(),
            'captaciones_mes' => Operation::where('type', 'captacion')->where('created_at', '>=', now()->startOfMonth())->count(),
            'exclusivas_mes' => self::exclusivasFirmadas(now()->startOfMonth(), now()),
        ];
    }

    /**
     * Tres embudos (2026-12-23): dueños, compradores e inquilinos, legal. Cada uno con su velocidad de respuesta en horas
     * hábiles, quién lo atiende y cuántos esperan hoy. Mismo periodo (90 días) para todo el bloque.
     */
    public static function demanda(): array
    {
        $embudo = rescue(fn () => EmbudoCanales::calcular(now()->subDays(90)), null, false);
        $porContactar = rescue(fn () => LeadResumen::aplicarBandeja(FormSubmission::query(), 'por_contactar')->get()
            ->countBy(fn ($l) => EmbudoCanales::segmento($l)), collect(), false);

        return [
            'embudo' => $embudo['total'] ?? null,
            'segmentos' => $embudo['segmentos'] ?? [],
            'por_contactar' => $porContactar->sum(),
            'por_contactar_seg' => $porContactar->all(),
            'responsables' => self::responsables(),
        ];
    }

    /** Quién atiende cada embudo: el reparto de leads (Configuración) y, en lo legal, los dos. */
    public static function responsables(): array
    {
        $s = rescue(fn () => DB::table('site_settings')->first(), null, false);
        $nombre = fn ($id) => $id ? \App\Models\User::whereKey($id)->value('name') : null;
        $sitio = $nombre($s->leads_sitio_user_id ?? null);
        $portales = $nombre($s->leads_portales_user_id ?? null);

        return ['duenos' => $sitio, 'compradores' => $portales,
            'legal' => collect([$sitio, $portales])->filter()->unique()->implode(' y ') ?: null, 'otros' => $sitio];
    }

    /**
     * Exclusivas firmadas en un periodo — UNA definición para el tablero (2026-12-23; antes el inventario contaba
     * operaciones creadas y el embudo, Acuerdos firmados): el Acuerdo firmado de una captación (etapa4_completed_at) o,
     * si ese dueño nunca tuvo captación firmada, la operación de venta/renta creada en el periodo.
     */
    public static function exclusivasFirmadas(\Carbon\Carbon $desde, \Carbon\Carbon $hasta): int
    {
        $capt = Schema::hasTable('captaciones');
        $firmadas = $capt ? DB::table('captaciones')->whereBetween('etapa4_completed_at', [$desde, $hasta])->pluck('client_id') : collect();
        $conAcuerdo = $capt ? DB::table('captaciones')->whereNotNull('etapa4_completed_at')->whereNotNull('client_id')->pluck('client_id')->flip() : collect();
        $ops = DB::table('operations')->whereIn('type', ['venta', 'renta'])->whereNull('cancelled_at')->whereBetween('created_at', [$desde, $hasta])
            ->get(['id', 'client_id'])->reject(fn ($o) => $o->client_id && $conAcuerdo->has($o->client_id));

        return $firmadas->map(fn ($c, $i) => $c ? 'c' . $c : 'a' . $i)
            ->merge($ops->map(fn ($o) => $o->client_id ? 'c' . $o->client_id : 'o' . $o->id))->unique()->count();
    }

    /**
     * Esta quincena contra la anterior (2026-12-23): lo que se mide en la revisión de 15 días. Por FECHA del hecho, no
     * por cohorte: lo que pasó en estos 15 días.
     */
    public static function quincena(): array
    {
        $fin = now();
        $corte = now()->subDays(15)->startOfDay();
        $ini = now()->subDays(30)->startOfDay();
        $leads = FormSubmission::whereNull('duplicate_of_id')->where('created_at', '>=', $ini)
            ->get(['id', 'form_type', 'source_page', 'payload', 'lead_tag', 'landing_post_id', 'created_at']);
        $panoramas = FormSubmission::where('payload', 'like', '%enviado_at%')->get(['id', 'payload'])
            ->map(fn ($l) => PanoramaLegal::guardado($l)['enviado_at'] ?? null)->filter()->map(fn ($f) => \Carbon\Carbon::parse($f));
        $periodo = function ($a, $b) use ($leads, $panoramas) {
            return [
                'leads_duenos' => $leads->filter(fn ($l) => $l->created_at->gte($a) && $l->created_at->lt($b) && EmbudoCanales::segmento($l) === 'duenos')->count(),
                'opiniones' => Schema::hasTable('property_valuations') ? DB::table('property_valuations')->where('delivered_at', '>=', $a)->where('delivered_at', '<', $b)->count() : 0,
                'exclusivas' => self::exclusivasFirmadas($a, $b),
                'panoramas' => $panoramas->filter(fn ($f) => $f->gte($a) && $f->lt($b))->count(),
            ];
        };

        return ['actual' => $periodo($corte, $fin), 'anterior' => $periodo($ini, $corte), 'desde' => $corte, 'antes_desde' => $ini,
            'constructoras' => self::constructoras()];
    }

    /** La punta compradora de predios: constructoras activas, cuántas dieron criterios por escrito y fichas mandadas. */
    public static function constructoras(): array
    {
        $con = Schema::hasTable('developer_contacts');
        $activas = $con ? DB::table('developer_contacts')->where('status', 'active') : null;

        return [
            'activas' => $con ? (clone $activas)->count() : 0,
            'con_criterios' => $con && Schema::hasColumn('developer_contacts', 'criterios_confirmados_at') ? (clone $activas)->whereNotNull('criterios_confirmados_at')->count() : 0,
            // Correos «Ficha técnica — …» que salieron (PropertyTechnicalFichaController); los detenidos por el modo prueba no cuentan
            'fichas_90' => Schema::hasTable('messages') ? DB::table('messages')->where('channel', 'email')->where('subject', 'like', 'Ficha técnica — %')
                ->whereNotIn('status', ['detenido', 'failed', 'queued', 'skipped', 'bounced'])->where('created_at', '>=', now()->subDays(90))->count() : 0,
        ];
    }

    /** Honorarios de casos legales que el cliente ACEPTÓ (Panorama → ¿Qué dijo? = Aceptó). Aún no es cobrado. */
    public static function honorariosLegales(): array
    {
        $casos = FormSubmission::where('payload', 'like', '%acepto%')->get(['id', 'payload'])
            ->map(fn ($l) => ['id' => $l->id, 'g' => PanoramaLegal::guardado($l)])
            ->filter(fn ($x) => ($x['g']['cotizacion_estado'] ?? null) === 'acepto' && (float) ($x['g']['cotizado'] ?? 0) > 0);

        return ['monto' => (float) $casos->sum(fn ($x) => (float) $x['g']['cotizado']), 'casos' => $casos->count(), 'ids' => $casos->pluck('id')->all()];
    }
}
