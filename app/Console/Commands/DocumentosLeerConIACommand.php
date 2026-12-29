<?php

namespace App\Console\Commands;

use App\Models\Document;
use App\Services\AddressDocumentAIExtractionService;
use App\Services\StatementDocumentAIExtractionService;
use Illuminate\Console\Command;

/**
 * Lee con IA los recibos de nómina, estados de cuenta y comprobantes de domicilio que se subieron desde el CRM antes
 * del 2026-12-29 y nunca se leyeron (ai_verification_status vacío). Cada uno es una llamada a la IA (Haiku); con
 * --dry-run solo los lista. docs/funcionalidades/documentos-y-revision.md
 */
class DocumentosLeerConIACommand extends Command
{
    protected $signature = 'documentos:leer-con-ia {--rental= : Solo los de esta renta} {--operation= : Solo los de este trato} {--dry-run : Solo lista lo que leería}';

    protected $description = 'Lee con IA nóminas, estados de cuenta y comprobantes de domicilio subidos sin lectura';

    public function handle(): int
    {
        $cats = array_merge(StatementDocumentAIExtractionService::CATEGORIES, AddressDocumentAIExtractionService::CATEGORIES);
        $docs = Document::query()->whereIn('category', $cats)->whereNull('ai_verification_status')
            ->whereIn('mime_type', StatementDocumentAIExtractionService::MEDIA_TYPES)
            ->when($this->option('rental'), fn ($q, $id) => $q->where('rental_process_id', $id))
            ->when($this->option('operation'), fn ($q, $id) => $q->where('operation_id', $id))
            ->with('client')->orderBy('id')->get();

        foreach ($docs as $d) {
            $this->line("doc #{$d->id} {$d->category} · {$d->label}" . ($d->client ? " · {$d->client->name}" : ' · sin persona'));
            if (! $this->option('dry-run')) {
                if (app(StatementDocumentAIExtractionService::class)->shouldExtract($d)) {
                    app(StatementDocumentAIExtractionService::class)->extract($d, $d->client);
                } else {
                    app(AddressDocumentAIExtractionService::class)->extract($d);
                }
                $d->refresh();
                $this->line('   → ' . ($d->ai_verification_status ?? '—') . ': ' . ($d->ai_verification_notes ?? ''));
            }
        }
        $this->info(($this->option('dry-run') ? '[dry-run] ' : '') . $docs->count() . ' documentos' . ($this->option('dry-run') ? ' por leer.' : ' leídos.'));

        return self::SUCCESS;
    }
}
