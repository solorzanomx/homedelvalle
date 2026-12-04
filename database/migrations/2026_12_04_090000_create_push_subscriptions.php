<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Avisos en el teléfono de la app "Home del Valle" (/m), 2026-12-04, docs/funcionalidades/seguimiento-movil.md.
// Una fila por teléfono/navegador suscrito; las preferencias de qué avisos recibir van en users.push_avisos.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_subscriptions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->text('endpoint');
            $t->string('endpoint_hash', 64)->unique();
            $t->string('p256dh', 255);
            $t->string('auth', 255);
            $t->string('dispositivo', 120)->nullable();
            $t->timestamp('ultimo_envio_at')->nullable();
            $t->timestamps();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->json('push_avisos')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_subscriptions');
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn('push_avisos');
        });
    }
};
