<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Borrador del correo que se escribe en la ficha del cliente (uno por cliente). Aparte de messages: un borrador no es contacto. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('correo_borradores')) {
            Schema::create('correo_borradores', function (Blueprint $t) {
                $t->id();
                $t->foreignId('client_id')->unique()->constrained()->cascadeOnDelete();
                $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $t->string('asunto', 200)->nullable();
                $t->text('mensaje')->nullable();
                $t->unsignedBigInteger('responde_a')->nullable();
                $t->json('adjuntos')->nullable();
                $t->text('indicaciones')->nullable();
                $t->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('correo_borradores');
    }
};
