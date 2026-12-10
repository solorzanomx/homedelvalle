<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Redes v3 (2026-12-10, docs/funcionalidades/redes-plan-mensual.md): plan del mes con aprobación y diseño editorial.
 * - slides: láminas del post editorial [{tipo, ...campos}] (portada, punto, cierre, foto, mito, dato).
 * - caption_fb: texto propio de Facebook (más conversacional; la liga va en el primer comentario).
 * - fb_comment_id: el comentario con la liga.
 * - plan_mes: 'YYYY-MM' si nació del plan mensual (no se publica sin aprobar).
 * - agente redes.editorial (Sonnet 5.5): escribe láminas y textos por red.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('facebook_posts', function (Blueprint $t) {
            $t->json('slides')->nullable();
            $t->text('caption_fb')->nullable();
            $t->string('fb_comment_id')->nullable();
            $t->string('plan_mes', 7)->nullable()->index();
        });

        if (! DB::table('ai_agent_configs')->where('key', 'redes.editorial')->exists()) {
            $row = [
                'key' => 'redes.editorial', 'label' => 'Redes: láminas y textos editoriales',
                'description' => 'Escribe los carruseles (portada, ideas, cierre) y los textos de Instagram y Facebook del plan mensual',
                'provider' => 'anthropic', 'model' => 'claude-sonnet-5-5', 'max_tokens' => 8000, 'temperature' => 0.70,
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
        Schema::table('facebook_posts', fn (Blueprint $t) => $t->dropColumn(['slides', 'caption_fb', 'fb_comment_id', 'plan_mes']));
        DB::table('ai_agent_configs')->where('key', 'redes.editorial')->delete();
    }
};
