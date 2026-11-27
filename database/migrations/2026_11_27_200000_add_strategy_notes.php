<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Observaciones del broker para la Estrategia del anuncio (ej. "remodelada al 100%, no es nueva"). */
return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('properties', 'strategy_notes')) {
            Schema::table('properties', fn (Blueprint $t) => $t->text('strategy_notes')->nullable());
        }
        if (!Schema::hasColumn('property_listing_strategies', 'broker_notes')) {
            Schema::table('property_listing_strategies', fn (Blueprint $t) => $t->text('broker_notes')->nullable());
        }
    }

    public function down(): void
    {
        Schema::table('properties', fn (Blueprint $t) => $t->dropColumn('strategy_notes'));
        Schema::table('property_listing_strategies', fn (Blueprint $t) => $t->dropColumn('broker_notes'));
    }
};
