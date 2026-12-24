<?php

namespace App\Console\Commands;

use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Support\FelicitacionTemporada;
use Illuminate\Console\Command;

/**
 * Deshace el «caliente» que puso un clic en la felicitación de temporada ANTES del arreglo del webhook (2026-12-23).
 *   php artisan correo:temporada-clics            → lista a quién tocaría (no cambia nada)
 *   php artisan correo:temporada-clics --aplicar  → la nota pasa a «🎄 dio clic en la felicitación» y, si no hay otra
 *     señal real en 30 días (contestó, llamada, visita…), el lead vuelve a tibio. Nunca borra nada.
 */
class FelicitacionTemporadaClicsCommand extends Command
{
    protected $signature = 'correo:temporada-clics {campana=navidad-2026} {--aplicar}';

    protected $description = 'Quita el «caliente» que puso un clic en la felicitación de temporada (no es señal de interés)';

    public function handle(): int
    {
        $c = FelicitacionTemporada::CAMPANAS[(string) $this->argument('campana')] ?? null;
        if (! $c) {
            $this->error('No existe esa campaña.');

            return self::FAILURE;
        }
        $notas = Interaction::where('type', 'note')->where('description', 'like', '🖱 Abrió el correo «' . $c['asunto'] . '%')->get();
        $this->info("{$notas->count()} leads dieron clic en «{$c['asunto']}» y se marcaron calientes por eso.");

        $tibios = 0;
        foreach ($notas as $nota) {
            $lead = FormSubmission::find($nota->form_submission_id);
            if (! $lead) {
                continue;
            }
            $otraSenal = ($lead->responded_at && $lead->responded_at->gte(now()->subDays(30)))
                || Interaction::where('form_submission_id', $lead->id)->where('id', '!=', $nota->id)->where('created_at', '>=', now()->subDays(30))
                    ->where(fn ($q) => $q->where('type', '!=', 'note')->orWhereNotNull('outcome'))->exists();
            $volver = $lead->lead_temperature === 'hot' && ! $otraSenal;
            $this->line(sprintf('  #%d %s · %s%s', $lead->id, $lead->full_name, $lead->lead_temperature,
                $volver ? ' → tibio' : ($otraSenal ? ' (se queda: tiene otra señal real reciente)' : '')));

            if ($this->option('aplicar')) {
                $nota->update(['description' => '🎄 Dio clic en la felicitación «' . $c['asunto'] . '» (no es señal de interés por sí sola).']);
                if ($volver) {
                    $lead->update(['lead_temperature' => 'warm']);
                    $tibios++;
                }
            }
        }
        $this->line($this->option('aplicar') ? "Listo: notas corregidas y {$tibios} leads de vuelta a tibio." : 'Nada cambió. Para aplicarlo: --aplicar');

        return self::SUCCESS;
    }
}
