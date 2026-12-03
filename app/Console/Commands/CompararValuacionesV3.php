<?php

namespace App\Console\Commands;

use App\Models\PropertyValuation;
use App\Services\Valuation\ValuationEngine;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Valuación v3 (2026-12-02): recalcula cada valuación con el motor nuevo y la compara con lo que se entregó.
 * NO guarda nada (cada una corre en una transacción que se deshace). docs/funcionalidades/observatorio-y-valuacion.md
 */
class CompararValuacionesV3 extends Command
{
    protected $signature = 'valuaciones:comparar-v3 {--limite=30}';

    protected $description = 'Antes/después de las valuaciones con el motor v3 (sin guardar)';

    public function handle(ValuationEngine $engine): int
    {
        $filas = [];
        $q = PropertyValuation::query()->whereNull('archived_at')->whereNotNull('total_value_mid')->latest()->limit((int) $this->option('limite'));
        foreach ($q->get() as $v) {
            $antes = (int) $v->total_value_mid;
            DB::beginTransaction();
            try {
                $r = $engine->calculate($v);
                $bm = $v->fresh()->base_meta ?? [];
                $despues = (int) $r->totalMid;
            } catch (\Throwable $e) {
                $despues = null;
                $bm = ['metodo' => 'error: ' . mb_substr($e->getMessage(), 0, 40)];
            } finally {
                DB::rollBack();
            }
            $filas[] = [$v->id, $v->created_at?->format('d/m/Y'), mb_substr((string) ($v->input_address ?: $v->input_colonia_raw), 0, 28), $v->input_type, $v->input_age_years,
                '$' . number_format($antes), $despues ? '$' . number_format($despues) : 'sin datos de su zona aún',
                $despues && $antes ? sprintf('%+d%%', round(($despues / $antes - 1) * 100)) : '—',
                ($bm['metodo'] ?? '') . (isset($bm['ambito']) ? " ({$bm['ambito']}, n={$bm['n']})" : '')];
        }
        $this->table(['ID', 'Fecha', 'Inmueble', 'Tipo', 'Años', 'Entregado', 'Motor v3', 'Cambio', 'Base'], $filas);
        $this->line('Nada se guardó. Para actualizar una, ábrela y pulsa Recalcular.');

        return self::SUCCESS;
    }
}
