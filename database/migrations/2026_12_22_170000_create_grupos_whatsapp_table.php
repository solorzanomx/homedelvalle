<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Grupos de WhatsApp por caso con folio y estado del ícono (docs/funcionalidades/grupos-whatsapp.md, 2026-12-22). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grupos_whatsapp', function (Blueprint $t) {
            $t->id();
            $t->string('linea', 20);                       // inmobiliaria | legal
            $t->unsignedInteger('numero');                 // consecutivo por línea: «HDV Legal 012»
            $t->string('folio', 40)->unique();
            $t->string('estado', 20);
            $t->string('estado_previo', 20)->nullable();   // para volver después de «En pausa» / «Requiere documentos»
            $t->timestamp('estado_desde')->nullable();
            $t->timestamp('ultimo_reporte_at')->nullable();
            $t->nullableMorphs('asunto');                  // FormSubmission (lead), Operation o Client
            $t->string('inmueble', 120)->nullable();       // cómo se llama el inmueble en el título del grupo
            $t->foreignId('responsable_id')->nullable()->constrained('users')->nullOnDelete();
            $t->json('historial')->nullable();
            $t->timestamps();
            $t->unique(['linea', 'numero']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grupos_whatsapp');
    }
};
