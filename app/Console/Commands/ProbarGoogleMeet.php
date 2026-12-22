<?php

namespace App\Console\Commands;

use App\Support\GoogleMeet;
use Illuminate\Console\Command;

/** Comprueba la conexión con Google Calendar/Meet (docs/funcionalidades/agenda-llamadas-y-calendario.md). */
class ProbarGoogleMeet extends Command
{
    protected $signature = 'google:probar-meet {correo : correo de Workspace de quien atiende, ej. alejandro@homedelvalle.mx}';

    protected $description = 'Crea y borra un evento de prueba con liga de Google Meet en ese calendario y dice qué falta si no se puede';

    public function handle(): int
    {
        [$ok, $msg] = GoogleMeet::probar((string) $this->argument('correo'));
        $ok ? $this->info($msg) : $this->error($msg);

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
