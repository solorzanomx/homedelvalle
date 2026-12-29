<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Pagarés: interés moratorio de 5% a 2% mensual (2026-12-29, Alejandro). 5% mensual = 60% anual, en la zona que los
 * jueces reducen por usura (SCJN 1a./J. 46/2014) y doble castigo con la pena de 10% del contrato. La cláusula editada en
 * `document_clauses` ignora el default del código: se corrige ahí también, solo si sigue diciendo 5%.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('document_clauses')->where('document_key', 'pagares')->where('clause_key', 'aceleracion')
            ->where('value', 'like', '%5% (CINCO POR CIENTO)%')->get(['id', 'value']) as $c) {
            DB::table('document_clauses')->where('id', $c->id)->update([
                'value' => str_replace('5% (CINCO POR CIENTO)', '2% (DOS POR CIENTO) MENSUAL', $c->value), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
    }
};
