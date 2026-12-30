<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Por qué se descartó un predio (plaza, edificio ya construido…), 2026-12-30. Recalcular no lo toca (no viene del cálculo). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('predio_prospectos', function (Blueprint $t) {
            if (! Schema::hasColumn('predio_prospectos', 'descarte_motivo')) {
                $t->string('descarte_motivo', 30)->nullable();
                $t->timestamp('descartado_at')->nullable();
                $t->unsignedBigInteger('descartado_por')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('predio_prospectos', fn (Blueprint $t) => $t->dropColumn(['descarte_motivo', 'descartado_at', 'descartado_por']));
    }
};
