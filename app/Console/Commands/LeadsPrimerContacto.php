<?php

namespace App\Console\Commands;

use App\Support\PrimerContacto;
use Illuminate\Console\Command;

/** Aviso al celular si un lead lleva 2 h / 24 h hábiles sin primer contacto (PrimerContacto, 2026-12-21). */
class LeadsPrimerContacto extends Command
{
    protected $signature = 'leads:primer-contacto';

    protected $description = 'Avisa al responsable si un lead lleva 2 h o 24 h hábiles sin que nadie le escriba';

    public function handle(): int
    {
        $this->info('Avisos: ' . PrimerContacto::avisar());

        return self::SUCCESS;
    }
}
