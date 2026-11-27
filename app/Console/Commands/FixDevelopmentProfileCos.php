<?php

namespace App\Console\Commands;

use App\Services\ConstructorValuationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Hasta el 2026-11-27, los presets de zonificación leían "/30" como lote mínimo y precargaban
 * COS 0.60 (HM 6/30 → CUS 3.60). Lo correcto es 30% de área libre → COS 0.70 → CUS 4.20.
 * Corrige SOLO los perfiles cuyo COS/CUS siguen siendo exactamente los del preset erróneo
 * (o sea, se autollenaron y nadie los ajustó a mano).
 */
class FixDevelopmentProfileCos extends Command
{
    protected $signature = 'development-profiles:fix-cos {--dry-run : Solo mostrar qué cambiaría}';

    protected $description = 'Corrige COS/CUS de perfiles de desarrollo llenados con los presets de zonificación erróneos';

    public function handle(): int
    {
        $erroneos = ConstructorValuationService::ZONIFICACIONES_VALORES_ERRONEOS;
        $catalogo = ConstructorValuationService::ZONIFICACIONES;
        $n = 0;

        $perfiles = DB::table('property_development_profiles')
            ->whereIn('zonificacion_key', array_keys($erroneos))
            ->get(['id', 'property_id', 'zonificacion_key', 'cos', 'cus']);

        foreach ($perfiles as $p) {
            $mal = $erroneos[$p->zonificacion_key];
            if (abs((float) $p->cos - $mal['cos']) > 0.001 || abs((float) $p->cus - $mal['cus']) > 0.001) {
                $this->line("  perfil #{$p->id} (propiedad {$p->property_id}) {$p->zonificacion_key}: COS {$p->cos} / CUS {$p->cus} — ajustado a mano, no se toca");
                continue;
            }
            $bien = $catalogo[$p->zonificacion_key];
            $this->info("  perfil #{$p->id} (propiedad {$p->property_id}) {$p->zonificacion_key}: COS {$p->cos} → {$bien['cos']} · CUS {$p->cus} → {$bien['cus']}");
            if (!$this->option('dry-run')) {
                DB::table('property_development_profiles')->where('id', $p->id)->update([
                    'cos' => $bien['cos'], 'cus' => $bien['cus'], 'updated_at' => now(),
                ]);
            }
            $n++;
        }

        $this->newLine();
        $this->info(($this->option('dry-run') ? '[DRY-RUN] ' : '') . "Perfiles corregidos: {$n} de {$perfiles->count()} con presets viejos.");
        return self::SUCCESS;
    }
}
