<?php

namespace App\Console\Commands;

use App\Support\RedesEditorial;
use Illuminate\Console\Command;

/**
 * Plan del mes de redes (2026-12-10, docs/funcionalidades/redes-plan-mensual.md): prepara los días pendientes
 * (Claude escribe las láminas y los textos; se renderizan) en tandas, porque no hay worker de colas. Cada 5 min.
 * --planear=YYYY-MM arma el calendario del mes (lo mismo que el botón «Planear el mes»).
 */
class PrepararPlanRedes extends Command
{
    protected $signature = 'social:preparar-plan {--planear= : arma el plan de ese mes (YYYY-MM)} {--n=4 : cuántos preparar por corrida}';

    protected $description = 'Redes: prepara los posts del plan mensual (láminas editoriales) y recuerda armar el siguiente mes';

    public function handle(RedesEditorial $ed): int
    {
        if ($mes = $this->option('planear')) {
            $this->info('Días armados: ' . $ed->planearMes($mes)->count());
        }
        $n = $ed->prepararPendientes((int) $this->option('n'));
        $this->info("Preparados: {$n}");
        if (RedesEditorial::recordarSiguienteMes()) {
            $this->info('Aviso: armar el plan del siguiente mes.');
        }

        return self::SUCCESS;
    }
}
