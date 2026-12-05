<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Lead repetido (la misma persona pidió informes otra vez, por otro canal) → ligado a su lead principal.
// 2026-12-04, docs/funcionalidades/leads-repetidos.md. Nunca se borra: cuenta para saber por dónde llegó.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('form_submissions', function (Blueprint $t) {
            $t->foreignId('duplicate_of_id')->nullable()->constrained('form_submissions')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('form_submissions', function (Blueprint $t) {
            $t->dropConstrainedForeignId('duplicate_of_id');
        });
    }
};
