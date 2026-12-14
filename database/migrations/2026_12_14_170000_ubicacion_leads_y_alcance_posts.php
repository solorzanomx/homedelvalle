<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Dónde está el inmueble y dónde vive el lead, y si un artículo sirve en todo el país o solo en la CDMX
 * (2026-12-14, docs/funcionalidades/nutricion-leads.md). La nutrición elige por la ubicación del inmueble.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('form_submissions', function (Blueprint $t) {
            if (! Schema::hasColumn('form_submissions', 'inmueble_estado')) {
                $t->string('inmueble_estado', 40)->nullable()->index();
                $t->string('inmueble_ciudad', 80)->nullable();
                $t->string('vive_en', 40)->nullable();
            }
        });
        if (! Schema::hasColumn('posts', 'alcance')) {
            Schema::table('posts', fn (Blueprint $t) => $t->string('alcance', 12)->nullable()->after('material_apoyo'));
        }
    }

    public function down(): void
    {
        Schema::table('form_submissions', fn (Blueprint $t) => $t->dropColumn(['inmueble_estado', 'inmueble_ciudad', 'vive_en']));
        Schema::table('posts', fn (Blueprint $t) => $t->dropColumn('alcance'));
    }
};
