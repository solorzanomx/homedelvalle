<?php

namespace App\Console\Commands;

use App\Support\ProtocoloLeads;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Escribe el Manual de procedimientos por tipo de lead desde ProtocoloLeads (la misma fuente que usa la IA).
 * Después de cambiar ProtocoloLeads: correr esto, commitear el .md y agregar una migración de resync
 * (o usar --bd para actualizar la base de datos local/servidor directamente).
 */
class LeadsManualProcedimientosCommand extends Command
{
    protected $signature = 'leads:manual-procedimientos {--bd : También actualiza el artículo en la base de datos}';

    protected $description = 'Genera el manual «Cómo atender cada tipo de lead» desde ProtocoloLeads';

    public const ARCHIVO = 'seeders/help-articles/procedimientos-por-tipo-de-lead.md';

    public function handle(): int
    {
        $md = ProtocoloLeads::manualMarkdown();
        file_put_contents(database_path(self::ARCHIVO), $md);
        $this->info('Escrito: database/' . self::ARCHIVO);
        if ($this->option('bd')) {
            DB::table('help_articles')->where('slug', 'procedimientos-por-tipo-de-lead')
                ->update(['content' => preg_replace('/^# .+\n+/', '', $md, 1), 'updated_at' => now()]);
            $this->info('Artículo actualizado en la base de datos.');
        }

        return self::SUCCESS;
    }
}
