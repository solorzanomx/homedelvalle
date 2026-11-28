<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Clientes convertidos desde un lead quedaron con lead_temperature en formato de lead (hot/warm/cold);
 * Clientes usa caliente/tibio/frio y no los mostraba. docs/funcionalidades/leads-seguimiento.md
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['hot' => 'caliente', 'warm' => 'tibio', 'cold' => 'frio'] as $de => $a) {
            DB::table('clients')->where('lead_temperature', $de)->update(['lead_temperature' => $a]);
        }
    }

    public function down(): void
    {
    }
};
