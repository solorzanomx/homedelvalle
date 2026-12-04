<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Minishlink\WebPush\VAPID;

/** Genera las claves VAPID de los avisos en el teléfono (una sola vez por servidor). No las guarda: se pegan en .env. */
class PushClaves extends Command
{
    protected $signature = 'push:claves';

    protected $description = 'Genera las claves para los avisos en el teléfono (agregar a .env)';

    public function handle(): int
    {
        if (config('services.webpush.public_key')) {
            $this->warn('Ya hay claves en .env. Si las cambias, todos tendrán que volver a activar los avisos.');

            return self::SUCCESS;
        }
        $k = VAPID::createVapidKeys();
        $this->line('Agrega estas 2 líneas al .env del servidor y luego corre: php artisan config:clear');
        $this->newLine();
        $this->line('WEBPUSH_PUBLIC_KEY=' . $k['publicKey']);
        $this->line('WEBPUSH_PRIVATE_KEY=' . $k['privateKey']);

        return self::SUCCESS;
    }
}
