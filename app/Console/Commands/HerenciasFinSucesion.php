<?php

namespace App\Console\Commands;

use App\Models\FormSubmission;
use App\Models\Task;
use App\Support\AvisosPush;
use App\Support\LeadResumen;
use App\Support\LeadSituacion;
use App\Support\RutaHerencia;
use Illuminate\Console\Command;

/**
 * El día en que una familia esperaba terminar la sucesión (RutaHerencia `fin_estimado`, 2026-12-13): tarea para
 * preguntarle qué hará con la casa (habitarla, rentarla o venderla). Es el momento en que deciden. Una vez por lead.
 */
class HerenciasFinSucesion extends Command
{
    protected $signature = 'herencias:fin-sucesion';

    protected $description = 'Crea la tarea «¿cómo quedó la sucesión?» el día en que la familia esperaba terminar';

    public function handle(): int
    {
        $n = 0;
        FormSubmission::whereNull('duplicate_of_id')->where('payload', 'like', '%fin_estimado%')->get()
            ->each(function (FormSubmission $l) use (&$n) {
                $ruta = (array) (($l->payload ?? [])['ruta_herencia'] ?? []);
                if (empty($ruta['fin_estimado']) || ! empty($ruta['aviso_fin_at']) || $ruta['fin_estimado'] > now()->toDateString()) {
                    return;
                }
                // Sin responsable, al primer admin activo (la tarea necesita dueño)
                $quien = LeadResumen::responsable($l) ?? \App\Models\User::where('role', 'admin')->where('is_active', true)->orderBy('id')->first();
                $nombre = LeadSituacion::nombreReal($l) ?: 'Lead de herencia';
                Task::create([
                    'user_id' => $quien?->id, 'client_id' => $l->client_id,
                    'title' => "🏠 {$nombre}: ¿cómo quedó la sucesión?",
                    'description' => "Hoy esperaban terminar la sucesión. Pregúntale qué harán con la casa (habitarla, rentarla o venderla).\n\nMensaje:\n"
                        . RutaHerencia::mensajeFin($l) . "\n\nLead: " . route('admin.form-submissions.show', $l),
                    'priority' => 'medium', 'status' => 'pending', 'due_date' => now()->toDateString(), 'source' => 'herencia',
                ]);
                $p = $l->payload;
                $p['ruta_herencia']['aviso_fin_at'] = now()->toDateTimeString();
                $l->update(['payload' => $p, 'next_follow_up_at' => now()]);
                if ($quien) {
                    try {
                        AvisosPush::enviar($quien, 'lead_nuevo', "🏠 {$nombre}: hoy esperaban terminar la sucesión", 'Pregúntale qué harán con la casa.', route('admin.form-submissions.show', $l, false));
                    } catch (\Throwable) {
                    }
                }
                $n++;
            });
        $this->info("Avisos: {$n}");

        return self::SUCCESS;
    }
}
