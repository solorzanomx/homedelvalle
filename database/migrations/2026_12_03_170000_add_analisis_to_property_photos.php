<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Galería de fotos (2026-12-03, docs/funcionalidades/galeria-fotos.md): espacio que detecta la IA (orden sugerido,
// texto alternativo, "faltan fotos de…"), calidad medida (oscura, borrosa, vertical) y huella para detectar repetidas.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('property_photos', function (Blueprint $table) {
            $table->string('espacio', 30)->nullable()->after('description');
            $table->json('calidad')->nullable()->after('espacio');
            $table->string('hash', 16)->nullable()->after('calidad');
            $table->timestamp('analizada_at')->nullable()->after('hash');
        });
    }

    public function down(): void
    {
        Schema::table('property_photos', function (Blueprint $table) {
            $table->dropColumn(['espacio', 'calidad', 'hash', 'analizada_at']);
        });
    }
};
