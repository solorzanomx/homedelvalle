<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Verificación en dos pasos del equipo y registro de accesos (2026-12-28, docs/funcionalidades/seguridad-accesos.md). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->text('two_factor_secret')->nullable();            // cifrado (cast encrypted)
            $t->text('two_factor_recovery_codes')->nullable();    // cifrado: hashes de los códigos de respaldo
            $t->timestamp('two_factor_confirmed_at')->nullable();
            $t->unsignedBigInteger('two_factor_ultimo_paso')->nullable(); // un código no se usa dos veces
        });

        Schema::create('accesos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('email', 150)->nullable();
            $t->string('resultado', 20);              // ok | contrasena | codigo | respaldo | inactivo
            $t->string('ip', 45)->nullable();
            $t->string('pais', 5)->nullable();        // CF-IPCountry
            $t->string('navegador', 120)->nullable();
            $t->string('dispositivo', 64)->nullable(); // sha256 de la cookie hdv_disp
            $t->boolean('dispositivo_nuevo')->default(false);
            $t->timestamp('created_at')->nullable();
            $t->index(['user_id', 'created_at']);
            $t->index(['email', 'created_at']);
            $t->index(['ip', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accesos');
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'two_factor_ultimo_paso']);
        });
    }
};
