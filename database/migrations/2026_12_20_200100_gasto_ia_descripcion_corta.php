<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Gastos de IA ya registrados: descripción corta; el desglose en centavos pasa a las notas (no se pierde). docs/funcionalidades/finanzas-gastos-fijos.md */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('transactions')->where('reference', 'like', 'ai-usage:%')->where('description', 'like', 'Gasto de IA %')->orderBy('id')
            ->each(function ($t) {
                $fecha = \Carbon\Carbon::parse($t->date)->locale('es')->isoFormat('D [de] MMMM');
                DB::table('transactions')->where('id', $t->id)->update([
                    'description' => 'Inteligencia artificial · ' . $fecha,
                    'notes' => trim(($t->notes ? $t->notes . ' · ' : '') . $t->description),
                ]);
            });
    }

    public function down(): void
    {
    }
};
