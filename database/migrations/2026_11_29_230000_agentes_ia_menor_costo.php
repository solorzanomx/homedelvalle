<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Menor costo (2026-11-29, pedido de Alejandro: "que no consuma mucho gasto").
 * docs/funcionalidades/agentes-ia-sonnet-5-5.md
 *  - Haiku 4.5 ($1/$5) → Haiku 5.5 ($0.10/$0.50) en leer/extraer/clasificar, razonamiento bajo.
 *    El razonamiento cuenta en max_tokens: límites chicos ampliados (clasificación 300 → 1024).
 *  - Blog en Sonnet 5.5: razonamiento medio → bajo (la guía recomienda "low" para redacción).
 * Solo toca agentes que sigan como los dejó la migración anterior (respeta cambios hechos a mano).
 */
return new class extends Migration
{
    private const HAIKU = [
        'carousel.discovery.blog' => 3000,
        'market.analysis' => 3000,
        'leads.classification' => 1024,
    ];

    public function up(): void
    {
        foreach (DB::table('ai_agent_configs')->where('provider', 'anthropic')->whereIn('model', ['claude-haiku-4-5-20251001', 'claude-haiku-4-5'])->get() as $a) {
            DB::table('ai_agent_configs')->where('id', $a->id)->update([
                'model' => 'claude-haiku-5-5',
                'effort' => 'low',
                'max_tokens' => max((int) $a->max_tokens, self::HAIKU[$a->key] ?? 2000),
                'updated_at' => now(),
            ]);
        }
        DB::table('ai_agent_configs')->whereIn('key', ['blog.topics', 'blog.generation'])
            ->where('model', 'claude-sonnet-5-5')->where('effort', 'medium')
            ->update(['effort' => 'low', 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('ai_agent_configs')->whereIn('key', array_keys(self::HAIKU))->where('model', 'claude-haiku-5-5')
            ->update(['model' => 'claude-haiku-4-5-20251001', 'effort' => null]);
    }
};
