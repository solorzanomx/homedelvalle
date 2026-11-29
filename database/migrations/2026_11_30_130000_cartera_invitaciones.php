<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Cartera con permiso: "¿Te aviso de opciones parecidas?" (docs/funcionalidades/cartera-con-permiso.md). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cartera_invitaciones', function (Blueprint $t) {
            $t->id();
            $t->string('token', 40)->unique();
            $t->foreignId('form_submission_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('email')->nullable()->index();
            $t->string('phone', 20)->nullable()->index();
            $t->string('canal', 20);                 // email | whatsapp
            $t->string('email_status', 20)->nullable(); // enviado | detenido | fallido
            $t->timestamp('confirmed_at')->nullable();
            $t->timestamp('declined_at')->nullable();
            $t->json('data')->nullable();            // lo que pidió: operación, tipo, rango, recámaras, colonias
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cartera_invitaciones');
    }
};
