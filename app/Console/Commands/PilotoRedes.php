<?php

namespace App\Console\Commands;

use App\Support\RedesPiloto;
use Illuminate\Console\Command;

/** Piloto automático de redes: arma y programa los posts de mañana; los lunes manda el reporte (2026-12-08). */
class PilotoRedes extends Command
{
    protected $signature = 'social:piloto {--reporte : solo el reporte semanal} {--dia= : fecha a planear (Y-m-d), default mañana}';

    protected $description = 'Piloto automático de redes: decide el tema, arma, programa y aprende';

    public function handle(RedesPiloto $piloto): int
    {
        if ($this->option('reporte')) {
            $this->line(RedesPiloto::reporteSemanal() ?? 'Sin publicaciones esta semana.');

            return self::SUCCESS;
        }
        if (! RedesPiloto::activo()) {
            $this->info('Piloto apagado.');

            return self::SUCCESS;
        }
        $dia = $this->option('dia') ? \Carbon\Carbon::parse($this->option('dia')) : null;
        $hechos = $piloto->planear($dia);
        $this->info("Programados: {$hechos->count()}");

        return self::SUCCESS;
    }
}
