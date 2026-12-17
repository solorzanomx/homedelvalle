<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ligas cortas propias (2026-12-17, docs/funcionalidades/ligas-cortas.md): homedelvalle.mx/l/Ab3xK9q en vez de una liga
 * firmada larguísima en WhatsApp. Sin bit.ly: las ligas son personales (lead + firma) y no deben pasar por un tercero.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ligas_cortas', function (Blueprint $t) {
            $t->id();
            $t->string('codigo', 12)->unique();
            $t->string('hash', 64)->unique();     // sha256 del destino: la misma liga larga siempre da el mismo código
            $t->text('destino');
            $t->unsignedInteger('clics')->default(0);
            $t->timestamp('ultimo_clic_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ligas_cortas');
    }
};
