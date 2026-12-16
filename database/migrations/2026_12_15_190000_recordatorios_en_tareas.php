<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Recordatorios de seguimiento iguales en leads y clientes (docs/funcionalidades/recordatorios.md):
 * un recordatorio es una tarea con `tipo = recordatorio`, ligada al lead (form_submission_id) o al cliente (client_id).
 * Al convertir el lead, sus recordatorios pasan al cliente. Ningún FK en cascada: el recordatorio no se borra con el lead.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $t) {
            if (! Schema::hasColumn('tasks', 'form_submission_id')) {
                $t->foreignId('form_submission_id')->nullable()->after('client_id')->constrained('form_submissions')->nullOnDelete();
            }
            if (! Schema::hasColumn('tasks', 'tipo')) {
                $t->string('tipo', 20)->nullable()->after('source')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $t) {
            if (Schema::hasColumn('tasks', 'form_submission_id')) {
                $t->dropConstrainedForeignId('form_submission_id');
            }
            if (Schema::hasColumn('tasks', 'tipo')) {
                $t->dropIndex(['tipo']);
                $t->dropColumn('tipo');
            }
        });
    }
};
