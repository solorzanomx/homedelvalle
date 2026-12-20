<?php

namespace App\Console\Commands;

use App\Support\GastosFijos;
use Illuminate\Console\Command;

/** Registra en Finanzas los gastos fijos que tocan hoy (o que se quedaron atrás). Idempotente. docs/funcionalidades/finanzas-gastos-fijos.md */
class FinanzasGastosFijosCommand extends Command
{
    protected $signature = 'finanzas:gastos-fijos';

    protected $description = 'Registra los cargos de los gastos fijos (Inmuebles24, EasyBroker, teléfono…) que ya tocaron';

    public function handle(): int
    {
        $n = GastosFijos::registrar();
        $this->info("Cargos registrados: {$n}");

        return self::SUCCESS;
    }
}
