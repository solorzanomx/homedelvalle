<?php

namespace App\Console\Commands;

use App\Models\FormSubmission;
use App\Support\LeadResumen;
use App\Support\PresentacionBlog;
use Illuminate\Console\Command;

/**
 * Leads del blog a los que nadie les ha escrito y que ya traían una respuesta de la IA guardada: se la cambia por la
 * presentación tranquila (2026-12-16, PresentacionBlog). La anterior queda en payload.ai_respuesta_anterior; nunca toca
 * un lead que ya tuvo un intento o que contestó.
 */
class PresentacionBlogLeads extends Command
{
    protected $signature = 'leads:presentacion-blog {--dry-run : Solo muestra a quiénes se les cambiaría}';

    protected $description = 'Pone la presentación tranquila como primer mensaje de los leads del blog sin contactar';

    public function handle(): int
    {
        $n = 0;
        FormSubmission::query()->whereNull('duplicate_of_id')->whereNull('client_id')->whereNotIn('status', ['lost', 'won'])
            ->whereNull('last_attempt_at')->whereNull('responded_at')->where(fn ($q) => $q->whereNull('unanswered_attempts')->orWhere('unanswered_attempts', 0))
            ->orderBy('id')->chunkById(200, function ($leads) use (&$n) {
                foreach ($leads as $lead) {
                    $p = $lead->payload ?? [];
                    if (! PresentacionBlog::aplica($lead) || PresentacionBlog::esSuya($p['ai_respuesta'] ?? null)) {
                        continue;
                    }
                    $n++;
                    $this->line("#{$lead->id} " . (\App\Support\LeadSituacion::nombreReal($lead) ?? 'sin nombre') . ' · ' . $lead->created_at?->format('d/m/Y'));
                    if ($this->option('dry-run')) {
                        continue;
                    }
                    if (! empty($p['ai_respuesta'])) {
                        $p['ai_respuesta_anterior'] = $p['ai_respuesta'];
                    }
                    $p['ai_respuesta'] = PresentacionBlog::mensaje($lead, LeadResumen::responsable($lead));
                    $lead->payload = $p;
                    $lead->saveQuietly();
                }
            });
        $this->info(($this->option('dry-run') ? 'Se cambiarían ' : 'Cambiados ') . $n . ' leads.');

        return self::SUCCESS;
    }
}
