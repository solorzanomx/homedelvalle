<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tareas creadas ANTES de 2026-12-31 sin su relación en columna (docs/funcionalidades/tareas.md):
 * - cuestionario de brokers: «💬 Escribirle a {nombre} (broker) para confirmar sus datos» → broker_id por nombre exacto
 *   (solo si hay UN broker con ese nombre);
 * - «✉️ Contestó {nombre o correo} (contacto histórico de EasyBroker)» → contacto_historico_id (solo si hay uno).
 * Solo llena lo vacío; no cambia títulos, fechas ni responsables.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('tasks', 'broker_id')) {
            return;
        }
        if (Schema::hasTable('brokers')) {
            DB::table('tasks')->whereNull('broker_id')->where('title', 'like', '%(broker)%')->select('id', 'title')->orderBy('id')
                ->chunk(500, function ($lote) {
                    foreach ($lote as $t) {
                        if (preg_match('/Escribirle a (.+?) \(broker\)/u', (string) $t->title, $m)) {
                            $ids = DB::table('brokers')->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower(trim($m[1]))])->limit(2)->pluck('id');
                            if ($ids->count() === 1) {
                                DB::table('tasks')->where('id', $t->id)->update(['broker_id' => $ids->first()]);
                            }
                        }
                    }
                });
        }
        if (Schema::hasTable('contactos_historicos') && Schema::hasColumn('tasks', 'contacto_historico_id')) {
            DB::table('tasks')->whereNull('contacto_historico_id')->where('source', 'historicos')->select('id', 'title')->orderBy('id')
                ->chunk(500, function ($lote) {
                    foreach ($lote as $t) {
                        if (preg_match('/Contestó (.+?) \(contacto histórico/u', (string) $t->title, $m)) {
                            $q = trim($m[1]);
                            $ids = DB::table('contactos_historicos')->where(fn ($w) => $w->where('email', mb_strtolower($q))->orWhere('nombre', $q))->limit(2)->pluck('id');
                            if ($ids->count() === 1) {
                                DB::table('tasks')->where('id', $t->id)->update(['contacto_historico_id' => $ids->first()]);
                            }
                        }
                    }
                });
        }
    }

    public function down(): void
    {
    }
};
