<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Relación a largo plazo (2026-12-16, docs/funcionalidades/relacion-largo-plazo.md): quien ya no busca, compró con otro o
 * terminó la nutrición sigue recibiendo un boletín trimestral por correo (mercado de su zona + artículo + «¿conoces a alguien
 * que quiera vender o rentar?»). Y «¿tiene inmueble propio? / compró en…» para avisar a los 3 años: futuro vendedor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('form_submissions', function (Blueprint $t) {
            $t->string('tiene_inmueble', 10)->nullable();      // si | no
            $t->date('compro_at')->nullable();                 // compró (con nosotros o con otro)
            $t->string('compro_donde', 160)->nullable();
            $t->timestamp('aviso_vendedor_at')->nullable();    // ya se avisó «compró hace 3 años»
        });
        Schema::create('relacion_envios', function (Blueprint $t) {
            $t->id();
            $t->string('trimestre', 10);                       // «T4 2026»
            $t->foreignId('form_submission_id')->nullable()->constrained()->nullOnDelete();
            $t->string('email');
            $t->string('token', 40)->unique();
            $t->string('status', 20)->default('enviado');      // enviado | detenido | fallido
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('clicked_at')->nullable();
            $t->string('clicked_que', 20)->nullable();         // articulo | calculadora | referido | mercado
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamps();
            $t->unique(['trimestre', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('relacion_envios');
        Schema::table('form_submissions', fn (Blueprint $t) => $t->dropColumn(['tiene_inmueble', 'compro_at', 'compro_donde', 'aviso_vendedor_at']));
    }
};
