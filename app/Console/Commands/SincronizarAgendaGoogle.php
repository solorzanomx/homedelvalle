<?php

namespace App\Console\Commands;

use App\Models\Interaction;
use App\Support\GoogleMeet;
use Illuminate\Console\Command;

/** Sube al Google Calendar las llamadas y visitas que ya estaban agendadas antes de conectarlo (docs/funcionalidades/agenda-llamadas-y-calendario.md). */
class SincronizarAgendaGoogle extends Command
{
    protected $signature = 'google:sincronizar-agenda {--dry-run : Solo dice cuántas subiría}';

    protected $description = 'Crea en el Google Calendar de cada responsable las llamadas, videollamadas y visitas próximas que todavía no están';

    public function handle(): int
    {
        $pendientes = Interaction::with(['user', 'client', 'formSubmission', 'property'])->whereIn('type', ['llamada', 'visit'])
            ->whereNull('completed_at')->whereNull('google_event_id')->where('scheduled_at', '>', now())
            ->where(fn ($q) => $q->whereNull('outcome')->orWhereNotIn('outcome', GoogleMeet::CANCELADAS))
            ->orderBy('scheduled_at')->get();
        $ok = 0;
        foreach ($pendientes as $i) {
            $cal = GoogleMeet::calendarioDe($i);
            $linea = $i->scheduled_at->format('Y-m-d H:i') . ' · ' . ($i->type === 'visit' ? 'visita' : $i->modalidad) . ' #' . $i->id . ' → ' . ($cal ?: 'sin correo @' . config('services.google_calendar.dominio'));
            if ($this->option('dry-run') || ! $cal) {
                $this->line($linea);
                continue;
            }
            if (GoogleMeet::crear($i)) {
                $ok++;
                $this->info($linea . ' ✓');
            } else {
                $this->warn($linea . ' — ' . GoogleMeet::$ultimoError);
            }
        }
        $this->info(($this->option('dry-run') ? 'Por subir: ' . $pendientes->count() : "Subidas: {$ok} de " . $pendientes->count()) . '.');

        return self::SUCCESS;
    }
}
