<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Nutrición de leads que no contestaron o "todavía no" (docs/funcionalidades/nutricion-leads.md). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('form_submissions', function (Blueprint $t) {
            $t->timestamp('nutricion_desde')->nullable();
            $t->date('nutricion_proximo')->nullable()->index();
            $t->unsignedSmallInteger('nutricion_toques')->default(0);
            $t->string('nutricion_token', 40)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('form_submissions', function (Blueprint $t) {
            $t->dropUnique(['nutricion_token']);
            $t->dropIndex(['nutricion_proximo']);
            $t->dropColumn(['nutricion_desde', 'nutricion_proximo', 'nutricion_toques', 'nutricion_token']);
        });
    }
};
