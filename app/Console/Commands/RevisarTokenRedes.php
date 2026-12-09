<?php

namespace App\Console\Commands;

use App\Support\RedesPublicador;
use Illuminate\Console\Command;

/** Revisa cada día que el token de la página siga sirviendo y avisa una vez si deja de servir (2026-12-08). */
class RevisarTokenRedes extends Command
{
    protected $signature = 'social:revisar-token';

    protected $description = 'Revisa el token de Facebook/Instagram y detecta la cuenta de Instagram ligada';

    public function handle(RedesPublicador $redes): int
    {
        $error = $redes->revisarToken();
        $this->info($error ? "Token con error: {$error}" : 'Token OK');

        return self::SUCCESS;
    }
}
