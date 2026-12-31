<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Contactos históricos: estado del correo (revisado sin mandar nada) y la felicitación por tandas. 2026-12-31 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('contactos_historicos', 'email_estado')) {
            Schema::table('contactos_historicos', function (Blueprint $t) {
                $t->string('email_estado', 20)->nullable()->index();   // ok, dominio, mal_escrito, desechable, invalido, rebote, baja, sin_correo
                $t->string('email_sugerido')->nullable();
                $t->timestamp('email_revisado_at')->nullable();
                $t->timestamp('felicitado_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('contactos_historicos', fn (Blueprint $t) => $t->dropColumn(['email_estado', 'email_sugerido', 'email_revisado_at', 'felicitado_at']));
    }
};
