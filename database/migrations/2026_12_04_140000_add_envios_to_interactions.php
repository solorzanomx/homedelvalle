<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Registro de lo que se le mandó a la persona de una visita (confirmación, recordatorio, nueva fecha, cancelación,
// cuestionario) con canal, fecha y quién (2026-12-04, docs/funcionalidades/seguimiento-movil.md).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('interactions', function (Blueprint $t) {
            $t->json('envios')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('interactions', function (Blueprint $t) {
            $t->dropColumn('envios');
        });
    }
};
