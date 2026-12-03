<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Models\Property;
use App\Models\User;

/**
 * Arma el mensaje de WhatsApp para un lead — lo usa Admin\FormSubmissionController::whatsappRedirect()
 * (botón "Responder por WhatsApp" de la ficha, la bandeja y el dashboard).
 *
 * 2026-11-29 (docs/funcionalidades/leads-seguimiento.md): un mensaje DISTINTO por toque de la cadencia
 * del procedimiento oficial ("Seguimiento de leads", Manual del Broker):
 *   toque 1 (día 0)  → primer contacto (o la respuesta de la IA si ya se generó)
 *   toque 2 (día 3)  → ángulo distinto: la propiedad concreta, opciones o un dato útil
 *   toque 3 (día 7)  → el último directo: "¿sigues buscando o pauso tu búsqueda?"
 *   toque 4 (día 14) → cierre amable, sin presión
 * Si el lead ya contestó, un mensaje de seguimiento normal. Siempre de "tú" y firmado con el nombre del
 * asesor ("soy Alejandro", nunca "somos Home del Valle"). Nunca pesos para predios (Analiza tu predio).
 * No envía nada: arma el texto y el asesor lo manda desde su WhatsApp.
 */
class LeadWhatsAppMessage
{
    public const TOQUES = [
        1 => 'Primer contacto',
        2 => 'Segundo toque (día 3): otro ángulo',
        3 => 'Último toque directo (día 7)',
        4 => 'Cierre amable (día 14)',
    ];

    /** Qué toque sigue: 1 si nadie le ha escrito; 0 si ya contestó (seguimiento normal). Máximo 4. */
    public static function toque(FormSubmission $lead): int
    {
        if ($lead->responded_at && (int) $lead->unanswered_attempts === 0) {
            return 0;
        }

        return min(4, (int) $lead->unanswered_attempts + 1);
    }

    public static function etiquetaToque(FormSubmission $lead): string
    {
        if (LeadNutricion::activa($lead)) {
            return '🌱 Nutrición (toque ' . max(1, (int) $lead->nutricion_toques) . ' de ' . LeadNutricion::MAX_TOQUES . ')';
        }
        $t = self::toque($lead);

        return $t === 0 ? 'Seguimiento (ya contestó)' : self::TOQUES[$t];
    }

    public static function build(FormSubmission $lead, ?User $asesor = null): string
    {
        $payload = $lead->payload ?? [];
        $asesor ??= auth()->user();
        if (LeadNutricion::activa($lead)) {
            return LeadNutricion::mensajeWhatsApp($lead, LeadNutricion::ultimoArticulo($lead) ?? LeadNutricion::siguienteArticulo($lead), $asesor);
        }
        // "Lead del blog" es el nombre de respaldo cuando no dejó nombre: nunca "Hola Lead"
        $nombre = explode(' ', (string) LeadSituacion::nombreReal($lead))[0] ?: '';
        $hola = $nombre !== '' ? "Hola {$nombre}" : 'Hola';
        $herencia = LeadSituacion::tema($lead) === 'sucesion';
        $quien = $asesor?->name ? 'soy ' . explode(' ', trim($asesor->name))[0] . ', de Home del Valle' : 'te escribo de Home del Valle';
        $colonia = LeadResumen::colonia($lead);
        $en = $colonia ? " en {$colonia}" : '';
        $propiedad = ! empty($payload['propiedad_local_id']) ? Property::find($payload['propiedad_local_id']) : null;
        $aviso = $propiedad?->title ?? ($payload['eb_titulo'] ?? $payload['titulo_aviso'] ?? null);
        $tipo = match (true) {
            $lead->lead_tag === 'LEAD_ANALIZA_PREDIO' || $lead->form_type === 'vendedor_predio' => 'predio',
            in_array($lead->form_type, ['vendedor', 'propietario_renta'], true) => 'propietario',
            in_array($lead->form_type, ['comprador', 'arrendatario', 'easybroker', 'inmuebles24'], true) || $aviso => 'busca',
            default => 'otro',
        };
        $buscando = $lead->form_type === 'arrendatario' || ($payload['eb_operacion'] ?? null) === 'renta' ? 'rentar' : 'comprar';

        return match (self::toque($lead)) {
            1 => $payload['ai_respuesta'] ?? ($herencia ? "{$hola}, {$quien}. Vi que estás revisando lo de la sucesión del inmueble{$en}. Si te sirve, te explico en una llamada breve qué camino te toca y por dónde empezar, sin costo ni compromiso. ¿Te queda mejor hoy o mañana?" : self::primero($hola, $quien, $tipo, $aviso, $propiedad, $payload, $en, $buscando)),
            2 => $herencia ? "{$hola}, {$quien}. Te escribo de nuevo por lo de la sucesión: te puedo compartir la lista de papeles que pide el notario para iniciarla, así ya sabes qué ir juntando. ¿Te la mando por aquí o prefieres por correo?" : self::segundo($hola, $quien, $tipo, $aviso, $en, $buscando),
            3 => $herencia ? "{$hola}, {$quien}. No quiero insistir de más: si por ahora no es momento de ver lo de la herencia, con un \"más adelante\" me basta. Cuando lo retomen, aquí estoy para orientarte." : self::tercero($hola, $quien, $tipo, $lead),
            4 => "{$hola}, {$quien}. Para no llenarte de mensajes, dejo tu solicitud en pausa. De vez en cuando te compartiré algo útil sobre " . ($herencia ? 'herencias e inmuebles' : 'tu tema') . "; si más adelante lo retomas, solo escríbeme y lo vemos.",
            default => "{$hola}, {$quien}. Te escribo para darle seguimiento a lo que platicamos. ¿Cómo vas? ¿Seguimos con el siguiente paso?",
        };
    }

    private static function primero(string $hola, string $quien, string $tipo, ?string $aviso, ?Property $propiedad, array $payload, string $en, string $buscando): string
    {
        if ($propiedad) {
            return "{$hola}, {$quien}. Vi tu interés en «{$propiedad->title}» ($" . number_format((float) $propiedad->price) . " {$propiedad->currency}). Sigue disponible. ¿Te gustaría visitarla esta semana?";
        }
        if (! empty($payload['eb_titulo'])) {
            return "{$hola}, {$quien}. Vi tu interés en «{$payload['eb_titulo']}»"
                . (! empty($payload['eb_precio']) ? " ({$payload['eb_precio']}" . (($payload['eb_operacion'] ?? null) === 'renta' ? ' de renta' : '') . ')' : '')
                . '. ¿Te gustaría visitarla esta semana?';
        }
        if (! empty($payload['eb_property_id'])) {
            return "{$hola}, {$quien}. Vi tu interés en la propiedad {$payload['eb_property_id']}. Con gusto te comparto los detalles. ¿Qué estás buscando: comprar o rentar?";
        }
        if ($aviso) {
            return "{$hola}, {$quien}. Vi tu interés en «{$aviso}»" . (! empty($payload['precio']) ? " ({$payload['precio']})" : '') . '. ¿Te gustaría visitarla esta semana?';
        }

        return match ($tipo) {
            'predio' => "{$hola}, {$quien}. Vi que analizaste tu predio{$en}. Con una revisión de 10 minutos te confirmo lo que permite construir y qué buscan hoy las constructoras en tu zona. ¿Te marco hoy o mañana?",
            'propietario' => "{$hola}, {$quien}. Recibí tu solicitud sobre tu inmueble{$en}. ¿Tienes 5 minutos para platicar de él?",
            'busca' => "{$hola}, {$quien}. Recibí tu búsqueda para {$buscando}{$en}. ¿Te marco 5 minutos para entender bien lo que necesitas?",
            default => "{$hola}, {$quien}. Recibí tu solicitud. ¿En qué horario te queda bien platicar?",
        };
    }

    private static function tercero(string $hola, string $quien, string $tipo, FormSubmission $lead): string
    {
        return match ($tipo) {
            'predio', 'propietario' => "{$hola}, {$quien}. No quiero insistir de más: ¿sigues pensando en " . ($lead->form_type === 'propietario_renta' ? 'rentar' : 'vender') . " o lo dejamos para más adelante? Con un \"más adelante\" me basta y no te escribo más.",
            default => "{$hola}, {$quien}. ¿Sigues buscando o pauso tu búsqueda? Si ya lo resolviste, con un \"ya\" me basta y no te escribo más.",
        };
    }

    private static function segundo(string $hola, string $quien, string $tipo, ?string $aviso, string $en, string $buscando): string
    {
        return match ($tipo) {
            'predio' => "{$hola}, {$quien}. Te escribo de nuevo por tu predio{$en}: en la revisión te confirmo la zonificación con la ficha oficial de SEDUVI y tus opciones (venta de contado o a cambio de departamentos). ¿Te queda mejor una llamada o te lo mando por aquí?",
            'propietario' => "{$hola}, {$quien}. Te escribo de nuevo: si me compartes la dirección o los m² aproximados de tu inmueble, te preparo una opinión de valor con lo que se está vendiendo{$en}. Sin costo ni compromiso.",
            'busca' => $aviso
                ? "{$hola}, {$quien}. ¿Sigue en pie tu interés en «{$aviso}»? Si no te terminó de convencer, dime qué buscas (zona, recámaras, presupuesto) y te mando 3 opciones parecidas."
                : "{$hola}, {$quien}. Para no mandarte cualquier cosa: ¿qué es lo indispensable en lo que buscas {$buscando}{$en}? Con eso te mando 3 opciones que sí encajen.",
            default => "{$hola}, {$quien}. Te escribo de nuevo por tu solicitud. ¿Te queda mejor que te llame o seguimos por aquí?",
        };
    }
}
