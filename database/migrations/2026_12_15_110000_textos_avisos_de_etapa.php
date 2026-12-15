<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Avisos de etapa (revisión de Marketing 2026-12-15): textos en el estilo de la casa (de tú, primera persona del
 * asesor, «opinión de valor», sin sonar a sistema) y descripción honesta: mientras no haya WhatsApp conectado,
 * el aviso sale por correo y como tarea al asesor con el WhatsApp listo (App\Support\AvisoDeEtapa).
 * Solo se reemplaza un texto si sigue igual al original (si alguien lo editó, se respeta).
 */
return new class extends Migration
{
    private const TEXTOS = [
        'Captación — avance de etapa: contacto' => [
            ['Hola {{nombre}}, ya estamos trabajando en tu captación con Home del Valle — en breve recibirás la presentación de nuestros servicios.'],
            'Hola {{nombre}}, gracias por tu tiempo. Ya estoy preparando la propuesta de cómo trabajaríamos tu inmueble; te la comparto en cuanto esté lista.',
            'propietario',
        ],
        'Captación — avance de etapa: visita' => [
            ['Hola {{nombre}}, agendamos la visita a tu inmueble. Cualquier duda antes de la cita, contáctanos.'],
            'Hola {{nombre}}, quedó agendada la visita a tu inmueble. Si te surge algo antes, escríbeme por aquí.',
            'propietario',
        ],
        'Captación — avance de etapa: avaluo' => [
            ['Hola {{nombre}}, ya tenemos avance en la valuación de tu inmueble. Tu asesor te compartirá los resultados en breve.'],
            'Hola {{nombre}}, ya estoy trabajando la opinión de valor de tu inmueble. En cuanto la tenga lista te la explico con calma.',
            'propietario',
        ],
        'Captación — avance de etapa: exclusiva' => [
            ['Hola {{nombre}}, ¡gracias por tu confianza! Tu Acuerdo de Representación está en proceso — pronto comenzamos con fotos y publicación.',
             'Hola {{nombre}}, ¡gracias por tu confianza! Tu contrato de exclusiva está en proceso — pronto comenzamos con fotos y publicación.'],
            'Hola {{nombre}}, gracias por tu confianza. El Acuerdo de Representación ya está en marcha; lo que sigue son las fotos y la publicación, y te voy avisando cada paso.',
            'propietario',
        ],
        'Venta — inmueble publicado' => [
            ['¡Hola {{nombre}}! Tu propiedad ya está publicada y visible para compradores. Puedes ver el avance completo de tu venta en tu portal: https://miportal.homedelvalle.mx'],
            'Hola {{nombre}}, tu inmueble ya está publicado. En tu portal puedes ver cómo va la promoción: https://miportal.homedelvalle.mx',
            'propietario',
        ],
        'Comprador — oferta aceptada' => [
            ['¡Felicidades {{nombre}}! Tu oferta fue aceptada. Sigue tu proceso de compra en tu portal: https://miportal.homedelvalle.mx'],
            '¡Felicidades, {{nombre}}! Tu oferta fue aceptada. Lo que sigue lo ves paso a paso en tu portal: https://miportal.homedelvalle.mx',
            'comprador',
        ],
        'Comprador — en investigación' => [
            ['Hola {{nombre}}, estamos verificando tu documentación y fondos para continuar con tu compra.'],
            'Hola {{nombre}}, estoy revisando tus documentos para avanzar con tu compra. Si falta algo, te aviso por aquí.',
            'comprador',
        ],
        'Comprador — contrato en preparación' => [
            ['Hola {{nombre}}, tu contrato de compraventa está en preparación. Te avisaremos cuando esté listo para firmar.'],
            'Hola {{nombre}}, ya estamos preparando el contrato de tu compra. Te aviso en cuanto esté listo para que lo revises.',
            'comprador',
        ],
        'Comprador — preparando entrega' => [
            ['Hola {{nombre}}, ya casi — estamos coordinando la firma ante notario y la entrega de tu nuevo inmueble.'],
            'Hola {{nombre}}, ya casi: estamos coordinando la firma ante notario y la entrega de tu inmueble.',
            'comprador',
        ],
        'Comprador — compra cerrada' => [
            ['¡Felicidades {{nombre}}! Tu compra se cerró con éxito. Gracias por confiar en Home del Valle.'],
            '¡Felicidades, {{nombre}}! Tu compra quedó cerrada. Gracias por confiar en Home del Valle.',
            'comprador',
        ],
    ];

    public function up(): void
    {
        foreach (self::TEXTOS as $nombre => [$viejos, $nuevo, $quien]) {
            $a = DB::table('automations')->where('name', $nombre)->first();
            if (! $a) {
                continue;
            }
            DB::table('automations')->where('id', $a->id)->update([
                'description' => "Avisa al {$quien} cuando su trato llega a esta etapa. Mientras el CRM no tenga WhatsApp conectado: correo al cliente + tarea al asesor con el WhatsApp listo.",
                'updated_at' => now(),
            ]);
            foreach (DB::table('automation_steps')->where('automation_id', $a->id)->where('type', 'send_whatsapp')->get() as $s) {
                $cfg = json_decode((string) $s->config, true) ?: [];
                if (in_array($cfg['message'] ?? null, $viejos, true)) {
                    $cfg['message'] = $nuevo;
                    DB::table('automation_steps')->where('id', $s->id)->update(['config' => json_encode($cfg, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
                }
            }
        }
    }

    public function down(): void {}
};
