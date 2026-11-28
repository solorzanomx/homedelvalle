<?php

use App\Models\Client;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * clients.interest_types guardado como texto suelto ("compra") por algunos formularios públicos:
 * la ficha del cliente tronaba y whereJsonContains no lo encontraba. Lo deja como lista JSON.
 * El modelo ya normaliza al leer/guardar (Client::interestTypes()).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('clients')->whereNotNull('interest_types')->select('id', 'interest_types')->orderBy('id')
            ->chunk(500, function ($rows) {
                foreach ($rows as $r) {
                    $n = Client::normalizarIntereses($r->interest_types);
                    $nuevo = $n === null ? null : json_encode($n);
                    if ($nuevo !== $r->interest_types) {
                        DB::table('clients')->where('id', $r->id)->update(['interest_types' => $nuevo]);
                    }
                }
            });
    }

    public function down(): void
    {
    }
};
