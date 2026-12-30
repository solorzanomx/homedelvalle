<?php

namespace App\Console\Commands;

use App\Models\Broker;
use App\Support\BrokerCuestionario;
use Illuminate\Console\Command;

/** Cuestionario de Brokers Externos: un correo por ciclo (al registrarlo y cada 12 meses); a los 7 días sin respuesta, tarea de WhatsApp. */
class BrokersCuestionario extends Command
{
    protected $signature = 'brokers:cuestionario {--dry-run : Solo lista a quién le toca}';

    protected $description = 'Cuestionario de Brokers Externos: un correo por ciclo y tarea de WhatsApp a quien no contesta (respeta el modo prueba)';

    public function handle(): int
    {
        $enviados = 0;
        $detenidos = 0;
        $tareas = 0;
        foreach (Broker::where('status', 'active')->whereNotNull('email')->orderBy('id')->get() as $b) {
            $toca = BrokerCuestionario::toca($b);
            if (! $toca) {
                continue;
            }
            if ($this->option('dry-run')) {
                $this->line("  {$b->name} <{$b->email}>: {$toca}");
                continue;
            }
            if ($toca === 'whatsapp') {
                $conCel = BrokerCuestionario::crearTarea($b);
                $tareas++;
                $this->line("  {$b->name}: tarea de WhatsApp" . ($conCel ? '' : ' (sin celular)'));
                continue;
            }
            $r = BrokerCuestionario::enviar($b);
            $r['ok'] ? $enviados++ : $detenidos++;
            $this->line("  {$b->name}: " . ($r['ok'] ? 'correo enviado' : $r['msg']));
        }
        $this->info("Correos: {$enviados} · No salieron: {$detenidos} · Tareas de WhatsApp: {$tareas}");

        return self::SUCCESS;
    }
}
