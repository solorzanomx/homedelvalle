<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * La respuesta sugerida aprende de cómo la corrige cada asesor (2026-12-27, docs/funcionalidades/estilo-respuestas.md).
 * - respuestas_corregidas: lo que propuso el CRM/IA y cómo lo mandó la persona (una por lead y toque).
 * - users.estilo_respuestas: reglas de estilo aprendidas de sus correcciones (editables).
 * - agente leads.estilo: compara y propone reglas generales.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('respuestas_corregidas', function (Blueprint $t) {
            $t->id();
            $t->foreignId('form_submission_id')->nullable()->constrained('form_submissions')->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('caso', 40)->nullable();
            $t->unsignedTinyInteger('toque')->default(1);
            $t->text('original');
            $t->text('final');
            $t->timestamp('aprendida_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'aprendida_at']);
        });
        if (! Schema::hasColumn('users', 'estilo_respuestas')) {
            Schema::table('users', fn (Blueprint $t) => $t->text('estilo_respuestas')->nullable());
        }
        if (Schema::hasTable('ai_agent_configs') && ! DB::table('ai_agent_configs')->where('key', 'leads.estilo')->exists()) {
            $row = [
                'key' => 'leads.estilo', 'label' => 'Leads: estilo aprendido de las correcciones',
                'description' => 'Compara la respuesta sugerida con la que el asesor mandó y propone reglas de estilo para las siguientes',
                'provider' => 'anthropic', 'model' => 'claude-sonnet-5-5', 'max_tokens' => 4000, 'temperature' => 0.30,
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
        Schema::dropIfExists('respuestas_corregidas');
        if (Schema::hasColumn('users', 'estilo_respuestas')) {
            Schema::table('users', fn (Blueprint $t) => $t->dropColumn('estilo_respuestas'));
        }
        DB::table('ai_agent_configs')->where('key', 'leads.estilo')->delete();
    }
};
