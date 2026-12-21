<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Asuntos y notas de correos ya guardados con «=?Windows-1252?Q?…?=»: se traducen a texto legible (docs/funcionalidades/correo-desde-la-ficha.md). */
return new class extends Migration
{
    public function up(): void
    {
        foreach ([['messages', 'subject'], ['messages', 'body'], ['interactions', 'description']] as [$tabla, $col]) {
            DB::table($tabla)->where($col, 'like', '%=?%?=%')->orderBy('id')->each(function ($r) use ($tabla, $col) {
                $nuevo = \App\Support\CorreoTexto::decodificar($r->{$col});
                if ($nuevo !== $r->{$col}) {
                    DB::table($tabla)->where('id', $r->id)->update([$col => $nuevo]);
                }
            });
        }
    }

    public function down(): void
    {
    }
};
