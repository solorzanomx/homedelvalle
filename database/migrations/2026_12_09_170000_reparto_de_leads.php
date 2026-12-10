<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reparto automático de leads (2026-12-09, docs/funcionalidades/leads-seguimiento.md):
 * los del sitio (formularios, blog, herramientas) → responsable de predios; los de portales (Inmuebles24 y demás vía
 * correo, EasyBroker) → responsable de ventas y rentas. Se eligen en Leads → «Reparto automático».
 * Valores iniciales: Alejandro (sitio) y Ana Laura (portales), buscados por nombre entre los usuarios del equipo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', function (Blueprint $t) {
            $t->unsignedBigInteger('leads_sitio_user_id')->nullable();
            $t->unsignedBigInteger('leads_portales_user_id')->nullable();
        });
        $equipo = fn (string $nombre) => DB::table('users')->whereIn('role', ['super_admin', 'admin', 'broker'])
            ->where('is_active', true)->where('name', 'like', $nombre . '%')->orderBy('id')->value('id');
        DB::table('site_settings')->update([
            'leads_sitio_user_id' => $equipo('Alejandro'),
            'leads_portales_user_id' => $equipo('Ana Laura') ?? $equipo('Ana'),
        ]);
    }

    public function down(): void
    {
        Schema::table('site_settings', fn (Blueprint $t) => $t->dropColumn(['leads_sitio_user_id', 'leads_portales_user_id']));
    }
};
