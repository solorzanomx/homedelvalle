<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Leads cuyo teléfono no tiene WhatsApp → bandeja «📞 Por llamar» (2026-12-14, docs/funcionalidades/leads-seguimiento.md). */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('form_submissions', 'sin_whatsapp_at')) {
            Schema::table('form_submissions', fn (Blueprint $t) => $t->timestamp('sin_whatsapp_at')->nullable()->index());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('form_submissions', 'sin_whatsapp_at')) {
            Schema::table('form_submissions', fn (Blueprint $t) => $t->dropColumn('sin_whatsapp_at'));
        }
    }
};
