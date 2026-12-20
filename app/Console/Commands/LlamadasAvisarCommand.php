<?php

namespace App\Console\Commands;

use App\Models\Interaction;
use App\Support\AvisosPush;
use App\Support\Llamadas;
use Illuminate\Console\Command;

/**
 * Aviso al celular 10 minutos antes de cada llamada o videollamada agendada (docs/funcionalidades/agenda-llamadas-y-calendario.md).
 * Una vez por llamada (`reminder_sent_at`; se limpia si cambia la hora). Solo al responsable; nunca al cliente.
 */
class LlamadasAvisarCommand extends Command
{
    protected $signature = 'llamadas:avisar';

    protected $description = 'Avisa al celular del asesor 10 minutos antes de sus llamadas agendadas';

    public function handle(): int
    {
        if (! AvisosPush::configurado()) {
            return self::SUCCESS;
        }
        $n = 0;
        foreach (Interaction::with(['user', 'client', 'formSubmission'])->where('type', Llamadas::TIPO)->whereNull('completed_at')->whereNull('reminder_sent_at')
            ->whereBetween('scheduled_at', [now(), now()->addMinutes(12)])->get() as $ll) {
            $ll->forceFill(['reminder_sent_at' => now()])->save();
            if (! $ll->user) {
                continue;
            }
            $url = $ll->form_submission_id ? route('movil.lead', $ll->form_submission_id, false) : ($ll->client_id ? route('movil.cliente', $ll->client_id, false) : route('movil.hoy', [], false));
            AvisosPush::enviar($ll->user, 'llamadas', ($ll->modalidad === 'video' ? '🎥 ' : '📞 ') . Llamadas::nombre($ll) . ' a las ' . $ll->scheduled_at->format('g:i a'),
                \Illuminate\Support\Str::limit(\Illuminate\Support\Str::contains((string) $ll->description, ': ') ? \Illuminate\Support\Str::after($ll->description, ': ') : 'En 10 minutos', 100),
                $url . '#llamadas', null, true);
            $n++;
        }
        $this->info("Avisos: {$n}");

        return self::SUCCESS;
    }
}
