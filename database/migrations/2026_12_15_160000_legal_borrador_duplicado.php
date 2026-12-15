<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Revisión de Legal (2026-12-15): el borrador «contrato exclusiva» del módulo Legal repetía el Acuerdo de Representación
 * (que vive en Documentos de marca con sus cláusulas). No se borra: queda borrador, privado y con un título que lo dice.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('legal_documents')) {
            return;
        }
        DB::table('legal_documents')->where('status', 'draft')->whereRaw('LOWER(title) = ?', ['contrato exclusiva'])
            ->update(['title' => '(No usar) contrato exclusiva — se usa el Acuerdo de Representación en Documentos de marca', 'is_public' => false, 'updated_at' => now()]);
    }

    public function down(): void {}
};
