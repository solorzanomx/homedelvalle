<?php

namespace App\Console\Commands;

use App\Models\Broker;
use App\Support\BrokerCuestionario;
use Illuminate\Console\Command;

/** Manda el cuestionario a los Brokers Externos: primer envío, recordatorios (días 7 y 21) y ciclo anual. */
class BrokersCuestionario extends Command
{
    protected $signature = 'brokers:cuestionario {--dry-run : Solo lista a quién le toca}';

    protected $description = 'Cuestionario de Brokers Externos: primer envío, recordatorios y confirmación anual (respeta el modo prueba)';

    public function handle(): int
    {
        $enviados = 0;
        $detenidos = 0;
        foreach (Broker::where('status', 'active')->whereNotNull('email')->orderBy('id')->get() as $b) {
            $toca = BrokerCuestionario::toca($b);
            if (! $toca) {
                continue;
            }
            if ($this->option('dry-run')) {
                $this->line("  {$b->name} <{$b->email}>: {$toca}");
                continue;
            }
            $r = BrokerCuestionario::enviar($b);
            $r['ok'] ? $enviados++ : $detenidos++;
            $this->line("  {$b->name}: " . ($r['ok'] ? $toca . ' enviado' : $r['msg']));
        }
        $this->info("Enviados: {$enviados} · No salieron: {$detenidos}");

        return self::SUCCESS;
    }
}
