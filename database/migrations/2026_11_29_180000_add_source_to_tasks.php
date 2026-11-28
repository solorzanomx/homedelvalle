<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Origen de una tarea (null = manual; automatizacion / portal / sistema) → marca "Auto" en Tareas. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tasks', 'source')) {
            Schema::table('tasks', fn (Blueprint $t) => $t->string('source', 30)->nullable());
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('tasks', 'source')) {
            Schema::table('tasks', fn (Blueprint $t) => $t->dropColumn('source'));
        }
    }
};
