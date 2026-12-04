<?php

namespace App\Console\Commands;

use App\Support\AvisosEquipo;
use Illuminate\Console\Command;

class PushResumen extends Command
{
    protected $signature = 'push:resumen';

    protected $description = 'Aviso de la mañana al teléfono del equipo: a cuántas personas les toca seguimiento hoy';

    public function handle(): int
    {
        $this->info('Avisos enviados: ' . AvisosEquipo::resumenManana());

        return self::SUCCESS;
    }
}
