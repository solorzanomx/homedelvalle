<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 2026-12-08: fecha propuesta de un borrador de campaña. La pone quien revisa (orden de publicación pensado: alternar
 * temas) y aprobar la respeta; Alejandro solo aprueba. published_at sigue siendo solo de programados/publicados.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('posts', 'publicar_el')) {
            Schema::table('posts', fn (Blueprint $t) => $t->timestamp('publicar_el')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('posts', 'publicar_el')) {
            Schema::table('posts', fn (Blueprint $t) => $t->dropColumn('publicar_el'));
        }
    }
};
