<?php

namespace App\Console\Commands;

use App\Models\Client;
use App\Models\Document;
use App\Services\IdDocumentAIVerificationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Vuelve a comparar (sin IA, con lo que ya leyó) las identificaciones subidas: las del inquilino contra su ficha
 * actual y las del aval contra el aval. Para los avisos «no coincide» viejos de antes del 2026-12-27.
 */
class RecompararIdentificaciones extends Command
{
    protected $signature = 'documentos:recomparar-ine {--dry-run : Solo dice cuántas cambiarían}';

    protected $description = 'Recompara las INE ya leídas contra los datos actuales del cliente y del aval';

    public function handle(IdDocumentAIVerificationService $svc): int
    {
        $dry = (bool) $this->option('dry-run');
        DB::beginTransaction();

        $clientes = Document::whereIn('category', array_merge(IdDocumentAIVerificationService::ID_CATEGORIES, ['curp']))
            ->whereNotNull('ai_extracted_data')->whereNotNull('client_id')
            ->where('category', 'not like', 'aval_%')->distinct()->pluck('client_id');
        $n = 0;
        foreach (Client::whereIn('id', $clientes)->get() as $c) {
            $n += $svc->recomparar($c);
        }

        // INE del aval: contra el aval (antes se comparaban contra el inquilino)
        $m = 0;
        Document::whereIn('category', ['aval_ine_frente', 'aval_ine_ambas'])->whereNotNull('ai_extracted_data')->get()
            ->each(function (Document $d) use ($svc, &$m) {
                $data = $d->ai_extracted_data;
                if (! is_array($data) || empty($data['legible']) || ($data['caras'] ?? null) === 'reverso') {
                    return;
                }
                [$status, $notes] = $svc->compararConAval($data, $d, $d->client);
                if ($status !== $d->ai_verification_status || $notes !== $d->ai_verification_notes) {
                    $this->line("  #{$d->id} ({$d->category}): {$d->ai_verification_status} → " . ($status ?? 'sin comparar') . " · {$notes}");
                    $d->update(['ai_verification_status' => $status, 'ai_verification_notes' => $notes]);
                    $m++;
                }
            });

        $dry ? DB::rollBack() : DB::commit();
        $this->info(($dry ? '[dry-run] ' : '') . "Identificaciones del cliente actualizadas: {$n} · del aval: {$m}");

        return self::SUCCESS;
    }
}
