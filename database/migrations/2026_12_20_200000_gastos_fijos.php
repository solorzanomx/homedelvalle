<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Gastos fijos (Inmuebles24, EasyBroker, ATT…) que se registran solos cada mes. docs/funcionalidades/finanzas-gastos-fijos.md */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('gastos_recurrentes')) {
            Schema::create('gastos_recurrentes', function (Blueprint $t) {
                $t->id();
                $t->string('nombre', 120);
                $t->string('categoria', 40)->default('other');
                $t->decimal('monto', 12, 2);
                $t->string('moneda', 3)->default('MXN');
                $t->unsignedTinyInteger('dia')->default(1);               // día del mes en que se cobra (31 = último día)
                $t->string('frecuencia', 20)->default('mensual');         // mensual | bimestral | trimestral | semestral | anual
                $t->date('desde');                                        // primer cobro que registra el sistema
                $t->date('hasta')->nullable();                            // último (contrato que termina)
                $t->string('metodo', 20)->default('card');                // payment_method de Transaction
                $t->boolean('variable')->default(false);                  // el monto cambia: el cargo queda «por confirmar»
                $t->boolean('activo')->default(true);
                $t->date('ultimo_registro')->nullable();
                $t->text('notas')->nullable();
                $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $t->timestamps();
            });
        }
        Schema::table('transactions', function (Blueprint $t) {
            if (! Schema::hasColumn('transactions', 'gasto_recurrente_id')) {
                $t->foreignId('gasto_recurrente_id')->nullable()->constrained('gastos_recurrentes')->nullOnDelete();
                $t->boolean('por_confirmar')->default(false);
            }
        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $t) {
            $t->dropConstrainedForeignId('gasto_recurrente_id');
            $t->dropColumn('por_confirmar');
        });
        Schema::dropIfExists('gastos_recurrentes');
    }
};
