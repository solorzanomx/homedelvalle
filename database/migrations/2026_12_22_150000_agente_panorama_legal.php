<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Agente que redacta «Lo que nos contaste» y «Nuestra lectura» del Panorama de tu caso (docs/funcionalidades/panorama-legal.md). */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('ai_agent_configs')->updateOrInsert(['key' => 'legal.panorama'], [
            'label' => 'Panorama de tu caso (redactar con IA)',
            'description' => 'Propone «Lo que nos contaste» y «Nuestra lectura de tu caso» con las respuestas y notas de la llamada; el equipo lo ajusta antes de enviar.',
            'provider' => 'anthropic', 'model' => 'claude-sonnet-5-5', 'max_tokens' => 3000, 'effort' => 'low',
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('ai_agent_configs')->where('key', 'legal.panorama')->delete();
    }
};
