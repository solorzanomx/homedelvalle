<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Redes fases 3 y 4 (2026-12-08): carrusel (fotos extra del artículo o de la propiedad), métricas traídas de
 * Facebook/Instagram y propiedades como fuente del post.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('facebook_posts', function (Blueprint $t) {
            if (! Schema::hasColumn('facebook_posts', 'extra_images')) {
                $t->json('extra_images')->nullable();
                $t->json('metricas')->nullable();
                $t->timestamp('metricas_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('facebook_posts', fn (Blueprint $t) => $t->dropColumn(['extra_images', 'metricas', 'metricas_at']));
    }
};
