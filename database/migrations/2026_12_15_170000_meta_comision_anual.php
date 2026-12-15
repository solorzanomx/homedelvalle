<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tablero del negocio (2026-12-15): meta anual de comisión que fija Alejandro. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('site_settings', 'meta_comision_anual')) {
            Schema::table('site_settings', fn (Blueprint $t) => $t->decimal('meta_comision_anual', 14, 2)->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('site_settings', 'meta_comision_anual')) {
            Schema::table('site_settings', fn (Blueprint $t) => $t->dropColumn('meta_comision_anual'));
        }
    }
};
