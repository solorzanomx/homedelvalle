<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// El comentario de una visita llega al dueño solo después de que el asesor lo revisa (2026-12-05): así nunca se cuela
// algo que identifique a quien visitó ni algo ofensivo. Los comentarios que el dueño ya veía quedan como aprobados.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('interactions', function (Blueprint $t) {
            $t->string('comentario_dueno_estado', 12)->nullable();   // pendiente | aprobado | oculto
            $t->text('comentario_dueno')->nullable();                 // el texto que ve el dueño (editable)
        });
        DB::table('interactions')->whereNotNull('visitor_comment')->where('visitor_comment', '!=', '')
            ->update(['comentario_dueno_estado' => 'aprobado']);
    }

    public function down(): void
    {
        Schema::table('interactions', function (Blueprint $t) {
            $t->dropColumn(['comentario_dueno_estado', 'comentario_dueno']);
        });
    }
};
