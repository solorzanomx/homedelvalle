<?php

namespace App\Http\Controllers;

use App\Support\LigasCortas;

/** homedelvalle.mx/l/{codigo} → la liga larga (firma y registro de apertura intactos). */
class LigaCortaController extends Controller
{
    public function __invoke(string $codigo)
    {
        $destino = LigasCortas::abrir($codigo);
        abort_unless($destino, 404);

        return redirect()->away($destino);
    }
}
