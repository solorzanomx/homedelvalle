<?php

namespace App\Support;

use App\Models\AiUsageLog;
use App\Models\Transaction;
use Illuminate\Support\Collection;

/**
 * El gasto de IA, legible (2026-12-20, Alejandro: «lo que se gasta con IA no me aparezcan tantos datos de gasto por centavo a
 * menos que quiera verlos»). `ai:rollup-usage` sigue guardando un gasto por día (categoría ai_tools); aquí se presenta como UN
 * renglón por mes en pesos, con nombres que se entienden. El detalle por día y por servicio solo cuando se pide.
 */
class GastoIA
{
    /** prefijo del servicio → para qué se usó */
    public const USOS = [
        'market.' => 'Observatorio de precios',
        'leads.' => 'Leads: clasificar y responder',
        'valuation.' => 'Opiniones de valor',
        'marketing.listing' => 'Estrategia de anuncios',
        'blog.images' => 'Blog: imágenes',
        'blog.' => 'Blog: artículos',
        'redes.' => 'Redes sociales',
        'facebook.' => 'Redes sociales',
        'portal.' => 'Portal: revisar documentos',
        'documents.' => 'Portal: revisar documentos',
        'propiedades.' => 'Fotos de propiedades',
        'adhoc.' => 'Búsquedas en internet',
    ];

    public static function uso(string $servicio): string
    {
        foreach (self::USOS as $pref => $txt) {
            if (str_starts_with($servicio, $pref)) {
                return $txt;
            }
        }

        return 'Otros';
    }

    /** Gasto de IA de un mes por uso, en MXN: ['total' => float, 'usos' => [uso => mxn], 'llamadas' => int]. */
    public static function delMes(int $anio, int $mes): array
    {
        $logs = rescue(fn () => AiUsageLog::whereYear('created_at', $anio)->whereMonth('created_at', $mes)->get(['service', 'cost_usd']), collect(), false);
        $tc = (float) config('ai_pricing.usd_mxn_rate', 18.5);
        $usos = $logs->groupBy(fn ($l) => self::uso((string) $l->service))->map(fn ($g) => round((float) $g->sum('cost_usd') * $tc, 2))->sortDesc();

        return ['total' => (float) $usos->sum(), 'usos' => $usos, 'llamadas' => $logs->count()];
    }

    /**
     * Los gastos de IA (ai_tools) de una consulta, juntos por mes: [['mes' => 'diciembre 2026', 'desde', 'hasta', 'total', 'dias']].
     *
     * @param \Illuminate\Database\Eloquent\Builder $q consulta de Transaction ya filtrada (sin orden)
     */
    public static function porMes($q): Collection
    {
        return (clone $q)->reorder()->where('category', 'ai_tools')->get(['date', 'amount'])
            ->groupBy(fn ($t) => \Carbon\Carbon::parse($t->date)->format('Y-m'))
            ->map(function ($g, $ym) {
                $ini = \Carbon\Carbon::parse($ym . '-01');

                return ['mes' => $ini->locale('es')->isoFormat('MMMM YYYY'), 'desde' => $ini->toDateString(), 'hasta' => $ini->copy()->endOfMonth()->toDateString(),
                    'total' => (float) $g->sum('amount'), 'dias' => $g->count()];
            })->sortByDesc('desde')->values();
    }

    public static function esIA(Transaction $t): bool
    {
        return $t->category === 'ai_tools';
    }
}
