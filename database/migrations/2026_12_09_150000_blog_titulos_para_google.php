<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Títulos para Google (2026-12-09, docs/funcionalidades/blog-aprendizaje.md): artículos que Google muestra mucho pero
 * reciben pocos clics → la IA propone 2 títulos/descripciones (meta, nunca el slug) y se mide el CTR antes y después.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $t) {
            $t->json('propuesta_titulos')->nullable();     // {opciones:[{meta_title,meta_description,por_que}], at, ctr, impresiones}
            $t->json('titulo_anterior')->nullable();       // {meta_title, meta_description, ctr, at}
            $t->timestamp('titulo_aplicado_at')->nullable();
        });

        if (! DB::table('ai_agent_configs')->where('key', 'blog.titulos')->exists()) {
            $row = [
                'key' => 'blog.titulos', 'label' => 'Blog: títulos para Google',
                'description' => 'Propone títulos y descripciones para artículos con muchas impresiones y pocos clics',
                'provider' => 'anthropic', 'model' => 'claude-sonnet-5-5', 'max_tokens' => 4000, 'temperature' => 0.50,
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
        Schema::table('posts', fn (Blueprint $t) => $t->dropColumn(['propuesta_titulos', 'titulo_anterior', 'titulo_aplicado_at']));
        DB::table('ai_agent_configs')->where('key', 'blog.titulos')->delete();
    }
};
