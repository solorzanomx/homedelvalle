<?php

namespace App\Console\Commands;

use App\Models\FormSubmission;
use App\Models\PushSubscription;
use App\Models\User;
use App\Support\AvisosEquipo;
use Illuminate\Console\Command;

/**
 * Lead ficticio para probar el aviso al teléfono (2026-12-04, docs/funcionalidades/seguimiento-movil.md). Se crea igual
 * que uno de portal (sin eventos: nada de correos) y pasa por AvisosEquipo::leadNuevo, que es el camino real.
 * Se marca con payload.prueba_aviso para borrarlo con --borrar.
 */
class PushPruebaLead extends Command
{
    protected $signature = 'push:prueba-lead {--usuario= : correo del usuario que debe recibirlo (default: el último que activó avisos)} {--sin-responsable : llega sin responsable, como los de portales} {--borrar : borra los leads de prueba}';

    protected $description = 'Crea un lead de prueba para revisar que llegue el aviso al teléfono (y lo borra con --borrar)';

    public function handle(): int
    {
        if ($this->option('borrar')) {
            $n = FormSubmission::whereNotNull('payload->prueba_aviso')->get()->each(fn ($l) => FormSubmission::withoutEvents(fn () => $l->delete()))->count();
            $this->info("Leads de prueba borrados: {$n}");

            return self::SUCCESS;
        }
        $u = $this->option('usuario') ? User::where('email', $this->option('usuario'))->first()
            : User::find(PushSubscription::latest()->value('user_id'));
        if (! $u) {
            $this->error('No encontré a quién mandarlo: nadie tiene avisos activados (o el correo no existe).');

            return self::FAILURE;
        }
        $l = FormSubmission::withoutEvents(fn () => FormSubmission::create([
            'form_type' => 'comprador', 'source_page' => '/prueba-aviso', 'full_name' => 'Prueba de aviso (borrar)',
            'email' => 'prueba-aviso@sin-correo.invalid', 'phone' => '5500000000', 'status' => 'new', 'lead_temperature' => 'warm',
            'assigned_to' => $this->option('sin-responsable') ? null : $u->id,
            'payload' => ['prueba_aviso' => true, 'mensaje' => 'Hola, busco un depa de 2 recámaras en Del Valle, ¿tienen algo?',
                'tipo_inmueble' => 'Departamento', 'presupuesto' => '$4,500,000', 'recamaras' => 2, 'zonas' => 'Del Valle'],
        ]));
        AvisosEquipo::leadNuevo($l);   // se manda al terminar el comando (igual que un lead real)
        $this->info("Lead de prueba #{$l->id} creado" . ($l->assigned_to ? " y asignado a {$u->name}" : ' sin responsable (avisa a todo el equipo)')
            . '. En unos segundos debe llegar el aviso. Para borrarlo: php artisan push:prueba-lead --borrar');

        return self::SUCCESS;
    }
}
