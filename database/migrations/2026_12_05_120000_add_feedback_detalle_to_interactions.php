<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Cuestionario de visita más útil (2026-12-05, docs/funcionalidades/visitas-opinion-y-promocion.md):
// qué mencionó (opciones de un toque), en cuánto lo vería bien y lo que comentó EN la visita (lo captura el asesor).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('interactions', function (Blueprint $t) {
            $t->json('feedback_tags')->nullable();
            $t->decimal('price_suggested', 14, 2)->nullable();
            $t->text('comentario_visita')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('interactions', function (Blueprint $t) {
            $t->dropColumn(['feedback_tags', 'price_suggested', 'comentario_visita']);
        });
    }
};
