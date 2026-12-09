<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Blog que aprende (2026-12-09, docs/funcionalidades/blog-aprendizaje.md):
 * - posts.revision_auto: lo que el revisor automático arregló y lo que marcó «⚠ Revisa».
 * - posts.body_ia: el texto tal como lo escribió la IA (para comparar con la versión revisada y sacar lecciones).
 * - posts.lecciones_at: cuándo se extrajeron las lecciones de ese borrador.
 * - post_search_stats / blog_search_queries: Search Console (clics, impresiones, posición) por post y por búsqueda.
 * - agente blog.lecciones (Sonnet 5.5): compara versión IA vs revisada y propone reglas.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $t) {
            $t->json('revision_auto')->nullable();
            $t->longText('body_ia')->nullable();
            $t->timestamp('lecciones_at')->nullable();
        });

        Schema::create('post_search_stats', function (Blueprint $t) {
            $t->id();
            $t->foreignId('post_id')->constrained()->cascadeOnDelete();
            $t->date('fecha');
            $t->unsignedInteger('clics')->default(0);
            $t->unsignedInteger('impresiones')->default(0);
            $t->decimal('posicion', 6, 2)->nullable();
            $t->timestamps();
            $t->unique(['post_id', 'fecha']);
        });

        // Últimos 28 días por búsqueda + página (se reemplaza en cada corrida)
        Schema::create('blog_search_queries', function (Blueprint $t) {
            $t->id();
            $t->string('consulta', 300);
            $t->string('pagina', 500);
            $t->foreignId('post_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedInteger('clics')->default(0);
            $t->unsignedInteger('impresiones')->default(0);
            $t->decimal('posicion', 6, 2)->nullable();
            $t->timestamps();
            $t->index('impresiones');
        });

        if (! DB::table('ai_agent_configs')->where('key', 'blog.lecciones')->exists()) {
            $row = [
                'key' => 'blog.lecciones', 'label' => 'Blog: lecciones de las correcciones',
                'description' => 'Compara el borrador de la IA con la versión revisada y propone reglas para los siguientes',
                'provider' => 'anthropic', 'model' => 'claude-sonnet-5-5', 'max_tokens' => 6000, 'temperature' => 0.30,
                'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ];
            if (Schema::hasColumn('ai_agent_configs', 'effort')) {
                $row['effort'] = 'low';
            }
            DB::table('ai_agent_configs')->insert($row);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('blog_search_queries');
        Schema::dropIfExists('post_search_stats');
        Schema::table('posts', fn (Blueprint $t) => $t->dropColumn(['revision_auto', 'body_ia', 'lecciones_at']));
        DB::table('ai_agent_configs')->where('key', 'blog.lecciones')->delete();
    }
};
