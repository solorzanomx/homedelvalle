<?php

namespace App\Console\Commands;

use App\Support\RutaSeguimiento;
use Illuminate\Console\Command;

/** 🗺 Ruta a la escritura: cierra los recordatorios de «quedó para…» cuyo paso ya está hecho (antes del aviso de las 9:00). */
class RutaCerrarCumplidos extends Command
{
    protected $signature = 'ruta:cerrar-cumplidos';

    protected $description = 'Cierra los recordatorios de compromisos de la Ruta a la escritura que ya se cumplieron';

    public function handle(): int
    {
        $n = RutaSeguimiento::cerrarCumplidos();
        $this->info("Recordatorios cerrados: {$n}");

        return self::SUCCESS;
    }
}
