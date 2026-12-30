<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Comprobante de la transferencia/depósito de cada cobro de la entrega (2026-12-30). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('rental_cobros', 'comprobante_document_id')) {
            Schema::table('rental_cobros', fn (Blueprint $t) => $t->unsignedBigInteger('comprobante_document_id')->nullable()->after('document_id'));
        }
    }

    public function down(): void
    {
        Schema::table('rental_cobros', fn (Blueprint $t) => $t->dropColumn('comprobante_document_id'));
    }
};
