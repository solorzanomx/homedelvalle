<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Piloto automático de redes (2026-12-08, docs/funcionalidades/redes-piloto.md): decide el tema, lo arma, lo programa
 * (silencio = aprobado, aviso un día antes) y aprende de los resultados.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('facebook_posts', function (Blueprint $t) {
            if (! Schema::hasColumn('facebook_posts', 'pilar')) {
                $t->string('pilar', 20)->nullable();
                $t->boolean('piloto')->default(false);
                $t->unsignedBigInteger('reciclado_de')->nullable();
            }
        });
        Schema::table('site_settings', function (Blueprint $t) {
            if (! Schema::hasColumn('site_settings', 'redes_piloto')) {
                $t->boolean('redes_piloto')->default(false);
                $t->unsignedTinyInteger('redes_piloto_por_dia')->default(2);
            }
        });
    }

    public function down(): void
    {
        Schema::table('facebook_posts', fn (Blueprint $t) => $t->dropColumn(['pilar', 'piloto', 'reciclado_de']));
        Schema::table('site_settings', fn (Blueprint $t) => $t->dropColumn(['redes_piloto', 'redes_piloto_por_dia']));
    }
};
