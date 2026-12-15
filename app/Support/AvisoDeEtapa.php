<?php

namespace App\Support;

use App\Mail\Portal\AvisoDuenoMail;
use App\Models\AutomationEnrollment;
use App\Models\Client;
use App\Models\ContactConsent;
use App\Models\PortalNotificationPreference;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Cuando una automatización quiere mandar WhatsApp y el CRM no tiene WhatsApp conectado (revisión de Marketing,
 * 2026-12-15): antes el mensaje quedaba «Omitido» y el cliente nunca se enteraba. Ahora:
 *  1. correo al cliente con el mismo aviso (pasa por el Mailer → modo prueba; respeta sus preferencias del Portal),
 *  2. tarea para hoy al asesor responsable con el mensaje y la liga de WhatsApp listos (lo manda él con un toque).
 * docs/funcionalidades/marketing-revision.md
 */
class AvisoDeEtapa
{
    /** Asunto / etiqueta / título del correo por automatización (operation_type.to_stage). */
    public const CORREO = [
        'captacion.contacto' => ['Ya estamos trabajando con tu inmueble', 'Tu inmueble'],
        'captacion.visita' => ['Quedó agendada la visita a tu inmueble', 'Tu inmueble'],
        'captacion.avaluo' => ['Estamos preparando la opinión de valor de tu inmueble', 'Tu inmueble'],
        'captacion.exclusiva' => ['Gracias por tu confianza', 'Tu inmueble'],
        'venta.publicacion' => ['Tu inmueble ya está publicado', 'Tu inmueble'],
        'venta_comprador.oferta_aceptada' => ['Tu oferta fue aceptada', 'Tu compra'],
        'venta_comprador.investigacion' => ['Estamos revisando tus documentos', 'Tu compra'],
        'venta_comprador.contrato' => ['Estamos preparando tu contrato', 'Tu compra'],
        'venta_comprador.entrega' => ['Ya casi: firma y entrega', 'Tu compra'],
        'venta_comprador.cierre' => ['Tu compra quedó cerrada', 'Tu compra'],
    ];

    /** Cuándo sale cada aviso, en el orden del proceso (pantalla Avisos automáticos). */
    public const CUANDO = [
        'captacion.contacto' => 'Su captación pasa a Contacto',
        'captacion.visita' => 'Su captación pasa a Visita',
        'captacion.avaluo' => 'Su captación pasa a Opinión de valor',
        'captacion.exclusiva' => 'Su captación pasa a Acuerdo de Representación',
        'venta.publicacion' => 'Su inmueble se publica',
        'venta_comprador.oferta_aceptada' => 'Le aceptan la oferta',
        'venta_comprador.investigacion' => 'Se revisan sus documentos',
        'venta_comprador.contrato' => 'Se prepara el contrato',
        'venta_comprador.entrega' => 'Se coordina firma y entrega',
        'venta_comprador.cierre' => 'Se cierra la compra',
    ];

    /** @return array{correo: bool, tarea_id: ?int, motivo: string} */
    public static function sinWhatsApp(AutomationEnrollment $enrollment, Client $client, string $texto, ?string $telefono): array
    {
        $correo = self::correo($enrollment, $client, $texto);
        $tarea = $telefono ? self::tarea($enrollment, $client, $texto, $telefono) : null;

        return ['correo' => $correo, 'tarea_id' => $tarea, 'motivo' => 'WhatsApp sin conectar: lo manda el asesor'];
    }

    public static function clave(AutomationEnrollment $enrollment): string
    {
        $c = (array) ($enrollment->automation?->trigger_config ?? []);

        return ($c['operation_type'] ?? '') . '.' . ($c['to_stage'] ?? '');
    }

    private static function correo(AutomationEnrollment $enrollment, Client $client, string $texto): bool
    {
        $email = ContactConsent::correo($client->email);
        if (! $email || (ContactConsent::estado($email, null)['email'] ?? null) === 'bounced') {
            return false;
        }
        $portal = $client->portalUser;
        if ($portal && ! PortalNotificationPreference::forUser($portal->id)->notify_process_updates) {
            return false;   // pidió no recibir avisos del proceso
        }
        $clave = self::clave($enrollment);
        [$asunto, $eyebrow] = self::CORREO[$clave] ?? ['Novedades de tu proceso con Home del Valle', 'Home del Valle'];
        $comprador = str_starts_with($clave, 'venta_comprador.');
        try {
            Mail::to($email)->send(new AvisoDuenoMail($asunto, $eyebrow, $asunto, $texto, [], null,
                $portal ? ($comprador ? 'Ver mi proceso de compra' : 'Ver mi inmueble') : null,
                $comprador ? '/' : '/mi-inmueble'));

            return true;
        } catch (\Throwable $e) {
            Log::warning('AvisoDeEtapa correo: ' . $e->getMessage());

            return false;
        }
    }

    private static function tarea(AutomationEnrollment $enrollment, Client $client, string $texto, string $telefono): ?int
    {
        $responsable = $client->assigned_user_id ?? $enrollment->automation?->created_by
            ?? User::query()->asignables()->where('role', 'admin')->value('id') ?? User::query()->asignables()->value('id');
        if (! $responsable) {
            return null;
        }
        $nombre = EstiloMensajes::pila($client->first_name ?: $client->name) ?: $client->name;
        $titulo = '📲 Avisar a ' . $nombre . ': ' . (self::CORREO[self::clave($enrollment)][0] ?? ($enrollment->automation?->name ?? 'aviso'));
        $ya = Task::where('client_id', $client->id)->where('title', $titulo)->whereNull('completed_at')->value('id');
        if ($ya) {
            return $ya;
        }

        return Task::create([
            'user_id' => $responsable, 'client_id' => $client->id, 'title' => $titulo,
            'description' => "El CRM no manda WhatsApp solo: mándalo tú desde tu teléfono.\n\nMensaje:\n{$texto}\n\nAbrir WhatsApp: " . self::wa($telefono, $texto),
            'priority' => 'media', 'status' => 'pending', 'due_date' => today(), 'source' => 'automatizacion',
        ])->id;
    }

    public static function wa(string $telefono, string $texto): string
    {
        $d = preg_replace('/\D/', '', $telefono);
        $d = strlen($d) === 10 ? '52' . $d : $d;

        return 'https://wa.me/' . $d . '?text=' . rawurlencode($texto);
    }
}
