<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Agentes de IA de Sonnet 4.6 → Sonnet 5.5 (2026-11-29, docs/funcionalidades/agentes-ia-sonnet-5-5.md).
 * Sonnet 5.5: $2/$10 por millón (4.6: $3/$15), mejor calidad; piensa por default (adaptive) y ese
 * razonamiento cuenta en max_tokens → cada agente lleva su `effort` y los límites chicos se amplían.
 * Solo toca agentes que SIGAN en claude-sonnet-4-6 (si en producción se cambió uno a mano, se respeta).
 */
return new class extends Migration
{
    /** key => [effort, max_tokens mínimo] */
    private const PLAN = [
        'carousel.generation'          => ['low', 6000],
        'valuation.narrative'          => ['low', 3000],
        'marketing.strategy'           => ['low', 4000],
        'blog.topics'                  => ['medium', 16000],
        'blog.generation'              => ['medium', 24000],
        'contracts.clause_suggestions' => ['medium', 8000],
    ];

    public function up(): void
    {
        if (! Schema::hasColumn('ai_agent_configs', 'effort')) {
            Schema::table('ai_agent_configs', fn (Blueprint $t) => $t->string('effort', 10)->nullable());
        }

        foreach (DB::table('ai_agent_configs')->where('provider', 'anthropic')->where('model', 'claude-sonnet-4-6')->get() as $a) {
            [$effort, $min] = self::PLAN[$a->key] ?? ['low', 4000];
            DB::table('ai_agent_configs')->where('id', $a->id)->update([
                'model' => 'claude-sonnet-5-5',
                'effort' => $effort,
                'max_tokens' => max((int) $a->max_tokens, $min),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        foreach (DB::table('ai_agent_configs')->where('model', 'claude-sonnet-5-5')->whereIn('key', array_keys(self::PLAN))->get() as $a) {
            DB::table('ai_agent_configs')->where('id', $a->id)->update(['model' => 'claude-sonnet-4-6', 'effort' => null]);
        }
    }
};
