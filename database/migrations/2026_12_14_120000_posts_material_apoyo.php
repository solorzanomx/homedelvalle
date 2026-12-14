<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Artículos «material de apoyo» (2026-12-14, docs/funcionalidades/blog-material-apoyo.md): textos para mandar a un
 * dueño que está decidiendo dar la exclusiva. Sin módulos de captación; se envían con liga personal desde la ficha.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('posts', 'material_apoyo')) {
            Schema::table('posts', fn (Blueprint $t) => $t->boolean('material_apoyo')->default(false)->after('show_succession_calculator'));
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('posts', 'material_apoyo')) {
            Schema::table('posts', fn (Blueprint $t) => $t->dropColumn('material_apoyo'));
        }
    }
};
