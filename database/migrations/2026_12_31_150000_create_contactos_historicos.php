<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 🗂 Contactos históricos (2026-12-31, docs/funcionalidades/contactos-historicos.md): la base vieja de EasyBroker
 * (2015–2026) en una tabla APARTE de clientes y leads, para que no entre a listas, boletines, cartera ni cumpleaños.
 * Solo es memoria: «ya lo conocíamos» en la ficha de un lead/cliente, y listas para pasar a mano lo que sirve.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contactos_historicos', function (Blueprint $t) {
            $t->id();
            $t->string('origen', 30)->default('easybroker');
            $t->string('huella', 64)->unique();          // sha1 de correo|teléfono: reimportar no duplica
            $t->string('nombre')->nullable();
            $t->string('empresa')->nullable();
            $t->string('puesto')->nullable();
            $t->string('tipo', 20)->index();             // propietario, constructor, broker, proveedor, comprador, inquilino, otro
            $t->string('etiquetas', 500)->nullable();
            $t->string('fuente', 120)->nullable();
            $t->text('notas')->nullable();
            $t->string('email')->nullable()->index();
            $t->string('telefono', 10)->nullable()->index(); // últimos 10 dígitos
            $t->json('otros')->nullable();               // teléfonos y correos adicionales
            $t->date('alta_en')->nullable()->index();
            $t->string('probabilidad', 20)->nullable();
            $t->string('pasado_a', 60)->nullable();      // «constructora», «broker», «cliente:12»… cuando se pasa a mano
            $t->timestamp('revisado_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contactos_historicos');
    }
};
