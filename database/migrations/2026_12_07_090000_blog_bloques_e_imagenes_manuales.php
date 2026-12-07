<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Campañas de blog por bloques (2026-12-07, docs/funcionalidades/blog-generador-herramientas.md):
 *  - blog_campaigns.imagenes_auto: false = las imágenes las sube Alejandro (la API de imágenes no se usa).
 *  - posts.revisado_at: el borrador ya pasó la revisión completa (texto, CTAs, SEO) y solo le faltan imágenes.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('blog_campaigns', 'imagenes_auto')) {
            Schema::table('blog_campaigns', fn (Blueprint $t) => $t->boolean('imagenes_auto')->default(true));
        }
        if (! Schema::hasColumn('posts', 'revisado_at')) {
            Schema::table('posts', fn (Blueprint $t) => $t->timestamp('revisado_at')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('blog_campaigns', 'imagenes_auto')) {
            Schema::table('blog_campaigns', fn (Blueprint $t) => $t->dropColumn('imagenes_auto'));
        }
        if (Schema::hasColumn('posts', 'revisado_at')) {
            Schema::table('posts', fn (Blueprint $t) => $t->dropColumn('revisado_at'));
        }
    }
};
