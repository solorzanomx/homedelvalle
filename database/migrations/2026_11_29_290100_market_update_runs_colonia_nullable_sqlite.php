<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Local (SQLite): igualar a producción — las corridas por zona no tienen colonia (en MySQL ya era NULL desde 2026-05-28). */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::table('market_update_runs', fn (Blueprint $t) => $t->unsignedBigInteger('market_colonia_id')->nullable()->change());
        }
    }

    public function down(): void
    {
    }
};
