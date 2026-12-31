<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Contactos históricos: con quién del CRM coincide cada uno (cliente, lead, broker, constructora, proveedor). 2026-12-31 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('contactos_historicos', 'en_crm')) {
            Schema::table('contactos_historicos', function (Blueprint $t) {
                $t->json('en_crm')->nullable();
                $t->boolean('esta_en_crm')->default(false)->index();
            });
        }
    }

    public function down(): void
    {
        Schema::table('contactos_historicos', fn (Blueprint $t) => $t->dropColumn(['en_crm', 'esta_en_crm']));
    }
};
