<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Trato de renta, Fase 1 (2026-11-29, caso real Renta #10 de oficinas) — docs/funcionalidades/trato-renta-pendientes-y-cobros.md
 *  - deposit_months: meses de depósito pactados (con guarantee_type 'deposito_garantia').
 *  - rental_cobros: cobros antes de la entrega (≠ rental_payments, que es el calendario de rentas mensuales de la renta activa) (depósito, primer mes…) con recibo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rental_processes', function (Blueprint $t) {
            if (! Schema::hasColumn('rental_processes', 'deposit_months')) {
                $t->decimal('deposit_months', 4, 1)->nullable()->after('deposit_amount');
            }
        });

        Schema::create('rental_cobros', function (Blueprint $t) {
            $t->id();
            $t->foreignId('rental_process_id')->constrained('rental_processes')->cascadeOnDelete();
            $t->string('concepto', 30);                    // deposito | primer_mes | renta | otro
            $t->decimal('monto', 12, 2);
            $t->date('fecha');
            $t->string('metodo', 30)->nullable();          // transferencia | efectivo | cheque | deposito
            $t->string('recibe', 20)->default('propietario'); // propietario | hdv
            $t->string('nota', 255)->nullable();
            $t->unsignedBigInteger('document_id')->nullable();   // recibo generado
            $t->foreignId('registered_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rental_cobros');
        Schema::table('rental_processes', fn (Blueprint $t) => $t->dropColumn('deposit_months'));
    }
};
