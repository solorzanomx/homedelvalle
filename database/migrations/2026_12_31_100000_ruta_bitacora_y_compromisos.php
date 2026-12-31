<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 🗺 Ruta a la escritura — bitácora por paso y «quedó para…» con recordatorio (2026-12-31). La nota única de cada paso
 * pasa a ser la primera entrada de su bitácora (no se pierde nada).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tramite_bitacora')) {
            Schema::create('tramite_bitacora', function (Blueprint $t) {
                $t->id();
                $t->foreignId('operation_id')->constrained()->cascadeOnDelete();
                $t->string('clave', 40);
                $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $t->string('tipo', 20);   // observacion | compromiso | recordatorio | hecho | deshacer | fecha | sistema
                $t->string('texto', 600);
                $t->date('fecha')->nullable();   // compromiso o recordatorio
                $t->timestamps();
                $t->index(['operation_id', 'clave']);
            });
        }
        Schema::table('tramite_pasos', function (Blueprint $t) {
            if (! Schema::hasColumn('tramite_pasos', 'compromiso_fecha')) {
                $t->date('compromiso_fecha')->nullable();
                $t->string('compromiso_texto', 300)->nullable();
                $t->foreignId('compromiso_task_id')->nullable()->constrained('tasks')->nullOnDelete();
            }
        });
        foreach (DB::table('tramite_pasos')->whereNotNull('nota')->get() as $p) {
            DB::table('tramite_bitacora')->insert([
                'operation_id' => $p->operation_id, 'clave' => $p->clave, 'user_id' => $p->hecho_por, 'tipo' => 'observacion',
                'texto' => $p->nota, 'created_at' => $p->updated_at, 'updated_at' => $p->updated_at,
            ]);
            DB::table('tramite_pasos')->where('id', $p->id)->update(['nota' => null]);
        }
    }

    public function down(): void
    {
        Schema::table('tramite_pasos', function (Blueprint $t) {
            if (Schema::hasColumn('tramite_pasos', 'compromiso_fecha')) {
                $t->dropConstrainedForeignId('compromiso_task_id');
                $t->dropColumn(['compromiso_fecha', 'compromiso_texto']);
            }
        });
        Schema::dropIfExists('tramite_bitacora');
    }
};
