<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Carta Oferta firmada fuera del CRM (DocuSign, en papel): el PDF firmado manda sobre el generado (docs/funcionalidades/oferta-firmada-y-aceptada.md). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_offers', function (Blueprint $t) {
            if (! Schema::hasColumn('purchase_offers', 'firmada_path')) {
                $t->string('firmada_path', 500)->nullable();
                $t->date('firmada_at')->nullable();
                $t->string('firmada_via', 30)->nullable();   // docusign | papel | otro
                $t->timestamp('aceptada_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('purchase_offers', fn (Blueprint $t) => $t->dropColumn(['firmada_path', 'firmada_at', 'firmada_via', 'aceptada_at']));
    }
};
