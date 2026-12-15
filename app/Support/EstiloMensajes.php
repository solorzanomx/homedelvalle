<?php

namespace App\Support;

use App\Models\FormSubmission;
use Carbon\Carbon;

/**
 * Cómo suenan los mensajes a leads y clientes (2026-12-14). Alejandro: «siempre dice “hola, soy Alejandro Solórzano de
 * Home del Valle, vi que usaste la calculadora”; el “vi” es la respuesta genérica que usan todos los spams… quiero algo
 * más orgánico y profesional, que no se sienta IA».
 *
 * Una sola fuente para la respuesta con IA (AILeadClassifierService), las plantillas de WhatsApp (LeadWhatsAppMessage,
 * RutaHerencia, LeadNutricion, MaterialApoyo) y el manual (ProtocoloLeads):
 *  - Saludo según la hora de la CDMX: «Buenas tardes, Ana.» (nunca «Hola, soy…»).
 *  - Presentación de persona, solo nombre de pila: «Te saluda Alejandro, de Home del Valle.» (usted: «Le saluda…»).
 *  - De dónde viene, en primera persona y sin «vi que»: «Me llegó tu consulta desde la calculadora de sucesión…».
 *  - Frases de correo masivo PROHIBIDAS (la IA se corrige una vez si aparece alguna).
 */
class EstiloMensajes
{
    /** Fórmulas que delatan un mensaje automático o de spam. */
    public const PROHIBIDAS = [
        'vi que', 'noté que', 'note que', 'me di cuenta', 'hola, soy', 'hola soy', 'espero que estés bien', 'espero que te encuentres',
        'espero que se encuentre', 'no dudes en', 'estaré encantado', 'estaría encantado', 'somos home del valle', '¡hola',
        'te escribo porque vi', 'quería ponerme en contacto', 'me pongo en contacto',
    ];

    public static function ahora(): Carbon
    {
        return now()->setTimezone('America/Mexico_City');
    }

    /** «Buenos días» (5–12 h), «Buenas tardes» (12–19 h) o «Buenas noches». */
    public static function buenas(?Carbon $hora = null): string
    {
        $h = (int) ($hora ?? self::ahora())->setTimezone('America/Mexico_City')->format('G');

        return match (true) {
            $h >= 5 && $h < 12 => 'Buenos días',
            $h >= 12 && $h < 19 => 'Buenas tardes',
            default => 'Buenas noches',
        };
    }

    /** «Buenas tardes, Ana.» / «Buenas tardes.» (sin nombre). */
    /** Solo el nombre de pila, en mayúscula inicial («CARLA VALERIE SMALLWOOD» → «Carla»). '' si no hay. */
    public static function pila(?string $nombre): string
    {
        $n = trim(explode(' ', trim((string) $nombre))[0] ?? '');

        return $n === '' ? '' : mb_convert_case(mb_strtolower($n), MB_CASE_TITLE);
    }

    public static function saludo(?string $nombre, ?Carbon $hora = null): string
    {
        $n = trim(explode(' ', trim((string) $nombre))[0] ?? '');

        return self::buenas($hora) . ($n !== '' ? ', ' . mb_convert_case(mb_strtolower($n), MB_CASE_TITLE) : '') . '.';
    }

    /** «Te saluda Alejandro, de Home del Valle.» (o «Le saluda…» de usted). Solo el nombre de pila. */
    public static function presentacion(?string $asesor, bool $usted = false): string
    {
        // Solo el nombre de pila (Alejandro, 2026-12-14: «solo el nombre, no apellido»)
        $asesor = trim(explode(' ', trim((string) $asesor))[0] ?? '');

        return $asesor !== ''
            ? ($usted ? 'Le saluda ' : 'Te saluda ') . $asesor . ', de Home del Valle.'
            : ($usted ? 'Le escribo de Home del Valle.' : 'Te escribo de Home del Valle.');
    }

    /** El arranque completo de un primer mensaje: saludo + presentación. */
    public static function inicio(?string $nombre, ?string $asesor, bool $usted = false): string
    {
        return self::saludo($nombre) . ' ' . self::presentacion($asesor, $usted);
    }

    /** De dónde viene el mensaje, como lo diría una persona (sin «vi que»). */
    public static function origen(FormSubmission $lead, ?string $articulo = null): string
    {
        $p = $lead->payload ?? [];
        $origen = (string) ($p['origen'] ?? '');

        return match (true) {
            $origen === 'blog_calculadora_sucesion' => 'Me llegó tu consulta desde la calculadora de sucesión de nuestro sitio',
            $origen === 'calculadora_valor' => 'Me llegó tu consulta sobre el valor de tu inmueble, desde nuestro sitio',
            ! empty($p['carta']) => 'Gracias por responder a la carta que le dejamos',
            $lead->lead_tag === 'LEAD_ANALIZA_PREDIO' && str_contains($origen, 'Carta') => 'Gracias por responder a la carta que le dejamos sobre su casa',
            $lead->lead_tag === 'LEAD_ANALIZA_PREDIO' => 'Me llegó el análisis de tu predio que revisaste en nuestro sitio',
            in_array($lead->form_type, ['easybroker', 'inmuebles24', 'interes_inmueble'], true) => 'Gracias por tu interés en el inmueble que publicamos',
            $articulo !== null => 'Me llegaron tus datos desde nuestro artículo' . ($articulo !== '' ? ' sobre ' . $articulo : ''),
            default => 'Me llegó tu solicitud desde homedelvalle.mx',
        };
    }

    /** ¿Termina con la pregunta? (lo último que se lee es lo que invita a contestar). Ignora ligas al final. */
    public static function terminaConPregunta(?string $texto): bool
    {
        $t = trim(preg_replace('#\s*https?://\S+\s*$#', '', trim((string) $texto)));

        return str_ends_with($t, '?');
    }

    /** La primera fórmula prohibida que aparece en el texto, o null. */
    public static function prohibida(?string $texto): ?string
    {
        $t = mb_strtolower((string) $texto);
        foreach (self::PROHIBIDAS as $f) {
            if (str_contains($t, $f)) {
                return $f;
            }
        }

        return null;
    }

    /** Reglas de estilo para el prompt de la IA. */
    public static function reglasIA(): string
    {
        return "  - ESTILO (decisión de Alejandro, 2026-12-14): que suene a una persona de una inmobiliaria seria que escribe un mensaje cuidado, no a plantilla ni a correo masivo. "
            . 'Nada de «vi que», «noté que», «me di cuenta», «espero que estés bien», «no dudes en», «estaré encantado», signos de admiración ni emojis. '
            . 'De dónde viene el mensaje, en primera persona y natural («Me llegó tu consulta desde…», «Recibí tu solicitud de…»). '
            . 'Frases completas y bien puntuadas; una idea concreta de SU caso, no generalidades.' . "\n"
            . '  - CIERRE (decisión de Alejandro, 2026-12-14): el ofrecimiento de ayuda va ANTES de la pregunta («Con gusto te acompaño en cada etapa…») y el mensaje TERMINA con la pregunta: nada después de ella, porque lo último que se lee es lo que invita a contestar. '
            . 'La pregunta es ABIERTA (que invite a contar: «¿en qué punto van…?», «¿qué es lo que más les preocupa?»), no de sí o no. '
            . 'Si se menciona la venta, como opción («si deciden vender»), nunca como propuesta. En herencias, NUNCA preguntes en el primer mensaje si están de acuerdo en vender.';
    }
}
