<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Colonias de la campaña piloto de cartas (2026-12-30, App\Support\CampanaPiloto). null = las de default. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('site_settings', 'prospeccion_colonias')) {
            Schema::table('site_settings', fn (Blueprint $t) => $t->text('prospeccion_colonias')->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('site_settings', 'prospeccion_colonias')) {
            Schema::table('site_settings', fn (Blueprint $t) => $t->dropColumn('prospeccion_colonias'));
        }
    }
};
