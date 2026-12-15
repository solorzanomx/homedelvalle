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
            'ventas_sin_comision' => Operation::where('type', 'venta')->where('status', 'completed')->whereNull('commission_amount')->count(),
        ];
    }

    public static function predios(): array
    {
        if (! Schema::hasTable('predio_prospectos')) {
            return [];
        }
        $q = fn () => PredioProspecto::query();

        return [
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
        $visitas = Interaction::where('type', 'visit')->where('scheduled_at', '>=', now()->subDays(14))->whereIn('property_id', $props->pluck('id'))
            ->distinct()->pluck('property_id')->flip();
        $filas = $props->map(fn (Property $p) => [
            'p' => $p, 'dias' => PropiedadLista::dias($p), 'mercado' => rescue(fn () => PropiedadLista::mercado($p), null, false),
            'renta' => in_array($p->operation_type, ['rental', 'temporary_rental'], true), 'sin_visitas' => ! isset($visitas[$p->id]),
        ]);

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
            'exclusivas_mes' => Operation::whereIn('type', ['venta', 'renta'])->where('created_at', '>=', now()->startOfMonth())->count(),
        ];
    }

    public static function demanda(): array
    {
        $desde = now()->subDays(30);
        $leads = FormSubmission::where('created_at', '>=', $desde)->whereNull('duplicate_of_id');
        $contactados = (clone $leads)->whereNotNull('contacted_at')->get(['created_at', 'contacted_at']);
        $horas = $contactados->map(fn ($l) => max(0, $l->created_at->diffInMinutes($l->contacted_at)) / 60)->sort()->values();
        $mediana = $horas->isEmpty() ? null : $horas[intdiv($horas->count(), 2)];
        $total = (clone $leads)->count();
        $embudo = rescue(fn () => EmbudoCanales::calcular(now()->subDays(90)), null, false);

        return [
            'leads_30' => $total,
            'contactados_pct' => $total ? round($contactados->count() / $total * 100) : null,
            'mediana_horas' => $mediana,
            'por_contactar' => rescue(fn () => LeadResumen::aplicarBandeja(FormSubmission::query(), 'por_contactar')->count(), null, false),
            'embudo' => $embudo['total'] ?? null,
            'canales' => isset($embudo['filas']) ? collect($embudo['filas'])->take(5) : collect(),
        ];
    }
}
