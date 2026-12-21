<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Agente de IA que redacta correos a clientes con todo el contexto del caso (docs/funcionalidades/correo-desde-la-ficha.md). */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('ai_agent_configs')->updateOrInsert(['key' => 'clientes.correo'], [
            'label' => 'Correo al cliente (redactar con IA)',
            'description' => 'Redacta el correo desde la ficha del cliente: lee el correo que contesta, sus notas, la captación, la opinión de valor y lo que ya se le mandó.',
            'provider' => 'anthropic', 'model' => 'claude-sonnet-5-5', 'max_tokens' => 4000, 'effort' => 'low',
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('ai_agent_configs')->where('key', 'clientes.correo')->delete();
    }
};
