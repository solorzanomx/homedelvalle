<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Seguimiento de herencias (2026-12-13, docs/funcionalidades/herencias-seguimiento.md):
 * - site_settings.guias_validadas: guías nuevas que Alejandro ya revisó con su notario (solo esas se ofrecen a leads).
 * - form_submissions.canal_preferido (whatsapp | correo) y permiso_nutricion_at: por dónde quiere recibir material y
 *   cuándo dijo que sí. La nutrición por WhatsApp solo va a quien dio permiso o ya contestó.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', fn (Blueprint $t) => $t->json('guias_validadas')->nullable());
        Schema::table('form_submissions', function (Blueprint $t) {
            $t->string('canal_preferido', 10)->nullable();
            $t->timestamp('permiso_nutricion_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', fn (Blueprint $t) => $t->dropColumn('guias_validadas'));
        Schema::table('form_submissions', fn (Blueprint $t) => $t->dropColumn(['canal_preferido', 'permiso_nutricion_at']));
    }
};
