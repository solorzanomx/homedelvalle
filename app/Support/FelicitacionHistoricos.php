<?php

namespace App\Support;

use App\Models\ContactoHistorico;
use App\Models\Task;
use App\Models\User;
use App\Services\EmailService;
use Illuminate\Support\Collection;

/**
 * Felicitación de año nuevo a la base vieja de EasyBroker, POR TANDAS (2026-12-31, docs/funcionalidades/contactos-historicos.md).
 * Solo correos revisados «ok», que no estén ya en el CRM, de los tipos que valen (constructores, propietarios, brokers,
 * proveedores) y no felicitados; los más recientes primero. Pocos al día para que los rebotes no castiguen al dominio.
 * Sale por EmailService (candado del modo prueba) con baja de un clic. Rebota → el webhook lo marca y la revisión lo
 * pasa a «rebote»; contesta → `contesto` + tarea para el responsable. Nunca se manda a toda la base de golpe.
 */
class FelicitacionHistoricos
{
    public const CAMPANA = 'historicos-2027';

    public const ASUNTO = 'Feliz 2027 de parte de Home del Valle';

    public const TIPOS = ['constructor', 'propietario', 'broker', 'proveedor'];

    public const MAX_TANDA = 100;

    /** Un renglón según quién es (lo único que cambia entre unos y otros). */
    public const RENGLON = [
        'constructor' => 'Seguimos conectando dueños de predios en Benito Juárez con constructoras. Si este año buscas terreno, cuéntanos qué te interesa y te avisamos cuando tengamos algo que encaje.',
        'propietario' => 'Si sigues teniendo tu inmueble y en algún momento piensas venderlo o rentarlo, con gusto te damos una opinión de valor sin costo.',
        'broker' => 'Si este año tienes clientes que buscan o venden en Benito Juárez, nos encantará trabajar juntos.',
        'proveedor' => 'Gracias por el trabajo que hemos hecho juntos; ojalá sigamos coincidiendo este año.',
    ];

    public static function pendientes(?array $tipos = null): \Illuminate\Database\Eloquent\Builder
    {
        return ContactoHistorico::query()
            ->whereIn('tipo', $tipos ?: self::TIPOS)
            ->where('email_estado', 'ok')
            ->where('esta_en_crm', false)
            ->whereNull('felicitado_at')
            ->orderByDesc('alta_en');
    }

    public static function nombrePila(?string $nombre): string
    {
        $p = trim((string) strtok(trim((string) $nombre), ' '));

        return mb_strlen($p) >= 2 && ! preg_match('/\d|@/', $p) ? mb_convert_case($p, MB_CASE_TITLE) : '';
    }

    public static function html(ContactoHistorico $c): string
    {
        return view('emails.historicos-anio-nuevo', [
            'nombre' => self::nombrePila($c->nombre),
            'renglon' => self::RENGLON[$c->tipo] ?? null,
            'baja' => $c->email && ! ModoPrueba::esDelEquipo($c->email) ? Entregabilidad::ligaBaja($c->email) : null,
        ])->render();
    }

    /** Manda una tanda. Devuelve ['enviado' => n, 'detenido' => n, 'fallo' => n]. */
    public static function tanda(int $cuantos, EmailService $mail, ?array $tipos = null, int $pausaMs = 600): array
    {
        @set_time_limit(300);
        $n = ['enviado' => 0, 'detenido' => 0, 'fallo' => 0, 'ya_en_crm' => 0];
        $cruce = new ContactosEnCrm;
        $hechos = 0;
        foreach (self::pendientes($tipos)->limit(self::MAX_TANDA * 3)->cursor() as $c) {
            if ($hechos >= max(1, min($cuantos, self::MAX_TANDA))) {
                break;
            }
            // Justo antes de mandar: si ya está en el CRM (aunque lo hayan dado de alta hoy), no se le escribe desde aquí
            if ($m = $cruce->de($c)) {
                $c->forceFill(['en_crm' => $m, 'esta_en_crm' => true])->saveQuietly();
                $n['ya_en_crm']++;
                continue;
            }
            $hechos++;
            $d = ['email' => $c->email, 'tipo' => 'historico-' . $c->tipo];
            try {
                if (! ModoPrueba::permitido($c->email)) {
                    $estado = 'detenido';   // modo prueba: no se marca como felicitado, se puede mandar después
                } else {
                    $estado = $mail->send($c->email, self::ASUNTO, self::html($c), self::nombrePila($c->nombre) ?: null) ? 'enviado' : 'fallo';
                }
            } catch (\Throwable $e) {
                $estado = 'fallo';
                \Illuminate\Support\Facades\Log::warning('FelicitacionHistoricos: no salió', ['error' => $e->getMessage()]);
            }
            if ($estado === 'enviado') {
                $c->forceFill(['felicitado_at' => now()])->saveQuietly();
            }
            FelicitacionTemporada::registrar(self::CAMPANA, $d, $estado);
            $n[$estado]++;
            if ($estado === 'detenido') {
                break;   // con el modo prueba prendido no tiene caso seguir
            }
            usleep($pausaMs * 1000);
        }

        return $n;
    }

    /** Un contacto histórico contestó un correo: queda vigente y se avisa con una tarea. Devuelve si era histórico. */
    public static function contesto(string $email): bool
    {
        $c = ContactoHistorico::where('email', mb_strtolower(trim($email)))->first();
        if (! $c) {
            return false;
        }
        $c->forceFill(['email_estado' => 'contesto'])->saveQuietly();
        $resp = User::whereIn('role', ['super_admin', 'admin'])->orderBy('id')->first();
        Task::create([
            'title' => \Illuminate\Support\Str::limit('✉️ Contestó ' . ($c->nombre ?: $c->email) . ' (contacto histórico de EasyBroker)', 250),
            'description' => 'Contestó un correo. Es ' . (ContactoHistorico::TIPOS[$c->tipo] ?? $c->tipo) . ' desde ' . ($c->alta_en?->year ?? '—')
                . ($c->notas ? ".\nNota de EasyBroker: " . \Illuminate\Support\Str::limit($c->notas, 400) : '.')
                . "\nLee su respuesta en el buzón y, si vale, dalo de alta desde Contactos históricos («+ Agregar como…»).",
            'user_id' => $resp?->id, 'due_date' => today()->toDateString(), 'priority' => 'high', 'status' => 'pending',
            'source' => 'historicos', 'tipo' => Recordatorios::TIPO,
        ]);

        return true;
    }

    /** Resumen para la pantalla. */
    public static function resumen(): array
    {
        return [
            'por_enviar' => self::pendientes()->count(),
            'enviados' => ContactoHistorico::whereNotNull('felicitado_at')->count(),
            'rebotaron' => ContactoHistorico::whereNotNull('felicitado_at')->where('email_estado', 'rebote')->count(),
            'contestaron' => ContactoHistorico::where('email_estado', 'contesto')->count(),
            'bajas' => ContactoHistorico::whereNotNull('felicitado_at')->where('email_estado', 'baja')->count(),
        ];
    }
}
