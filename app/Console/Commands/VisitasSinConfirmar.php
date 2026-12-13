<?php

namespace App\Console\Commands;

use App\Models\Interaction;
use App\Models\Task;
use App\Models\User;
use App\Support\AvisosPush;
use App\Support\SeguimientoMovil;
use Illuminate\Console\Command;

/**
 * Visitas que no han confirmado a ~3 horas (2026-12-13, docs/funcionalidades/agendar-visitas.md): mucha gente no da
 * clic a la liga; una llamada corta es lo que más confirma. Tarea «📞 Llama para confirmar» + aviso al celular, una vez
 * por visita (aviso_sin_confirmar_at). Cada 15 minutos.
 */
class VisitasSinConfirmar extends Command
{
    protected $signature = 'visits:sin-confirmar';

    protected $description = 'Avisa al asesor para llamar a las visitas que no han confirmado a 3 horas';

    public function handle(): int
    {
        $visitas = Interaction::with(['property', 'user'])->where('type', 'visit')->whereNull('confirmed_at')->whereNull('completed_at')
            ->whereNull('aviso_sin_confirmar_at')->whereBetween('scheduled_at', [now()->addMinutes(45), now()->addHours(3)])
            ->where(fn ($q) => $q->whereNull('outcome')->orWhereNotIn('outcome', ['cancelada', 'cancelled', 'no_asistio']))
            ->get();
        foreach ($visitas as $v) {
            $v->update(['aviso_sin_confirmar_at' => now()]);
            $quien = $v->user ?? User::whereIn('role', ['super_admin', 'admin'])->where('is_active', true)->first();
            $nombre = SeguimientoMovil::nombre($v->contactName() ?? 'la persona');
            $hora = $v->scheduled_at->format('g:i a');
            Task::create([
                'user_id' => $quien?->id, 'client_id' => $v->client_id,
                'title' => "📞 Llama para confirmar: {$nombre} a las {$hora}",
                'description' => "No ha confirmado la visita" . ($v->property ? ' a «' . $v->property->title . '»' : '') . ". Una llamada corta: «¿Seguimos en pie a las {$hora}?».\n\nVisita: " . route('movil.visita', $v),
                'priority' => 'high', 'status' => 'pending', 'due_date' => now()->toDateString(), 'source' => 'visita',
            ]);
            if ($quien) {
                try {
                    AvisosPush::enviar($quien, 'visitas', "📞 {$nombre} no ha confirmado ({$hora})", 'Llámale para confirmar la visita.', route('movil.visita', $v, false));
                } catch (\Throwable) {
                }
            }
        }
        $this->info('Avisos: ' . $visitas->count());

        return self::SUCCESS;
    }
}
