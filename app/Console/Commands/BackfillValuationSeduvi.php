<?php

namespace App\Console\Commands;

use App\Models\PropertyValuation;
use App\Services\PredioLookupService;
use Illuminate\Console\Command;

/**
 * Llena seduvi_data en valuaciones creadas antes de 2026-11-27 (cuando se empezó a guardar),
 * leyendo la dirección escrita. No toca precios ni recalcula nada.
 */
class BackfillValuationSeduvi extends Command
{
    protected $signature = 'valuations:backfill-seduvi {--dry-run : Solo mostrar qué encontraría} {--force : Volver a consultar aunque ya tenga datos}';

    protected $description = 'Agrega los datos de SEDUVI + catastro a las Opiniones de Valor que aún no los tienen';

    public function handle(PredioLookupService $lookup): int
    {
        $q = PropertyValuation::query()->whereNotNull('input_address')->where('input_address', '!=', '');
        if (!$this->option('force')) {
            $q->whereNull('seduvi_data');
        }

        $encontradas = 0; $sinDatos = 0; $sinNumero = 0;
        foreach ($q->with('colonia')->cursor() as $v) {
            $sd = $lookup->paraValuacion(null, null, $v->colonia?->name ?? $v->input_colonia_raw, null, $v->input_address);
            if (!$sd) {
                $sinNumero++;
                $this->line("  #{$v->id} {$v->input_address} → sin calle/número reconocible");
                continue;
            }
            if ($sd['encontrado']) {
                $encontradas++;
                $f = $sd['ficha'];
                $this->info("  #{$v->id} {$v->input_address} → {$f['direccion']} ({$f['colonia']}) H{$f['niveles']}/{$f['area_libre']}" . (($sd['unidad']['interior'] ?? null) ? " · {$sd['unidad']['interior']}" : ''));
            } else {
                $sinDatos++;
                $this->warn("  #{$v->id} {$v->input_address} → no encontrado");
            }
            if (!$this->option('dry-run')) {
                $v->forceFill(['seduvi_data' => $sd])->saveQuietly();
            }
        }

        $this->newLine();
        $this->info(($this->option('dry-run') ? '[DRY-RUN] ' : '') . "Con datos: {$encontradas} · No encontradas: {$sinDatos} · Sin número en la dirección: {$sinNumero}");
        return self::SUCCESS;
    }
}
