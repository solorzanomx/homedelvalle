<?php

namespace App\Console\Commands;

use App\Models\FormSubmission;
use App\Support\LeadNutricion;
use Illuminate\Console\Command;

/** Toque mensual de la nutrición de leads (docs/funcionalidades/nutricion-leads.md). Correo pasa por EmailService (modo prueba). */
class NutrirLeads extends Command
{
    protected $signature = 'leads:nutrir {--max=40} {--dry-run}';

    protected $description = 'Manda el contenido del mes a los leads en nutrición (correo con permiso o tarea de WhatsApp al asesor)';

    public function handle(): int
    {
        $leads = FormSubmission::whereNotNull('nutricion_desde')
            ->whereDate('nutricion_proximo', '<=', now()->toDateString())
            ->orderBy('nutricion_proximo')->limit((int) $this->option('max'))->get();

        $cuenta = ['correo' => 0, 'tarea' => 0, 'fin' => 0, 'nada' => 0];
        foreach ($leads as $lead) {
            if ($this->option('dry-run')) {
                $this->line("#{$lead->id} · " . \App\Support\LeadSituacion::tema($lead) . ' · ' . (LeadNutricion::siguienteArticulo($lead)?->title ?? 'sin artículo'));

                continue;
            }
            $cuenta[LeadNutricion::tocar($lead)]++;
        }
        $this->info("Leads: {$leads->count()} · correos {$cuenta['correo']} · tareas {$cuenta['tarea']} · terminaron {$cuenta['fin']}");

        return self::SUCCESS;
    }
}
