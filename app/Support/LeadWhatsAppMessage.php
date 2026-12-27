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

        // Predio (Analiza tu predio / Vende a desarrolladora): su secuencia según lo que dijo (SecuenciaPredio, 2026-12-21)
        return min(SecuenciaPredio::aplica($lead) ? SecuenciaPredio::total($lead) : 4, (int) $lead->unanswered_attempts + 1);
    }

    /** Abrió en los últimos 14 días la liga de un inmueble que le mandamos (Enviar a interesados): mensaje de ese inmueble. */
    private static function porClic(FormSubmission $lead, string $hola, string $quien, ?User $asesor): ?string
    {
        // rescue: bases mínimas de pruebas sin la tabla de envíos (el mensaje sigue con su camino normal)
        $r = rescue(fn () => \App\Models\PropertySendRecipient::with('property')->where('form_submission_id', $lead->id)->whereNotNull('clicked_at')
            ->where('clicked_at', '>=', now()->subDays(14))->latest('clicked_at')->first(), null, false);
        $p = $r?->property;
        if (! $p || ! in_array($p->status, ['available', 'reserved'], true)) {
            return null;
        }
        $horarios = HorariosVisita::frase($asesor, $p);

        return "{$hola} {$quien} Te escribo por «{$p->title}», el inmueble que te compartimos. Sigue disponible y con gusto te lo enseño. "
            . ($horarios ? "¿Te queda verlo {$horarios}?" : '¿Te gustaría verlo esta semana?');
    }

    /**
     * ¿Propone un día que ya pasó? («¿Te queda el martes 15 a las 5:00 pm…?» guardado días antes, 2026-12-16: la caja seguía
     * ofreciendo el martes 15 el miércoles 16). Busca «día N» y lo ubica en ±40 días; si alguno solo cae en el pasado, venció.
     */
    public static function horariosVencidos(?string $texto): bool
    {
        $dias = ['domingo' => 0, 'lunes' => 1, 'martes' => 2, 'miércoles' => 3, 'miercoles' => 3, 'jueves' => 4, 'viernes' => 5, 'sábado' => 6, 'sabado' => 6];
        if (! preg_match_all('/\b(lunes|martes|mi[eé]rcoles|jueves|viernes|s[aá]bado|domingo)\s+(\d{1,2})\b/iu', (string) $texto, $m, PREG_SET_ORDER)) {
            return false;
        }
        $hoy = EstiloMensajes::ahora()->startOfDay();
        foreach ($m as $x) {
            $w = $dias[mb_strtolower($x[1])] ?? null;
            $fechas = collect(range(-40, 40))->map(fn ($o) => $hoy->copy()->addDays($o))
                ->filter(fn ($f) => $f->day === (int) $x[2] && $f->dayOfWeek === $w);
            if ($fechas->isNotEmpty() && ! $fechas->contains(fn ($f) => $f->gte($hoy))) {
                return true;
            }
        }

        return false;
    }

    public static function etiquetaToque(FormSubmission $lead): string
    {
        if (LeadNutricion::activa($lead)) {
            return '🌱 Nutrición (toque ' . max(1, (int) $lead->nutricion_toques) . ' de ' . LeadNutricion::MAX_TOQUES . ')';
        }
        $t = self::toque($lead);

        if ($t > 0 && SecuenciaPredio::aplica($lead)) {
            return SecuenciaPredio::etiqueta($lead, $t);
        }

        return $t === 0 ? 'Seguimiento (ya contestó)' : self::TOQUES[$t];
    }

    /**
     * El mensaje editado a mano para el toque en que va (2026-12-27, docs/funcionalidades/estilo-respuestas.md): lo guardó
     * la persona en la ficha del lead antes de mandarlo. Al avanzar de toque deja de aplicar; regenerar con IA lo borra.
     */
    public static function editado(FormSubmission $lead): ?string
    {
        $e = ($lead->payload ?? [])['wa_editado'] ?? null;

        return is_array($e) && (int) ($e['toque'] ?? 0) === self::toque($lead) && trim((string) ($e['texto'] ?? '')) !== '' ? (string) $e['texto'] : null;
    }

    /** Lo que propone el CRM para este toque sin la edición a mano (para comparar y aprender). */
    public static function propuesta(FormSubmission $lead, ?User $asesor = null): string
    {
        return self::build($lead, $asesor, false);
    }

    public static function build(FormSubmission $lead, ?User $asesor = null, bool $conEdicion = true): string
    {
        if ($conEdicion && ($editado = self::editado($lead)) !== null) {
            return $editado;
        }
        $payload = $lead->payload ?? [];
        // Firma quien LLEVA al lead; si no tiene responsable, quien lo manda (2026-12-04)
        $asesor = LeadResumen::responsable($lead) ?? $asesor ?? auth()->user();
        if (LeadNutricion::activa($lead)) {
            return LeadNutricion::mensajeWhatsApp($lead, LeadNutricion::ultimoArticulo($lead) ?? LeadNutricion::siguienteArticulo($lead), $asesor);
        }
        // "Lead del blog" es el nombre de respaldo cuando no dejó nombre: nunca "Hola Lead"
        $nombre = explode(' ', (string) LeadSituacion::nombreReal($lead))[0] ?: '';
        // «Buenas tardes, Ana. Te saluda Alejandro Solórzano, de Home del Valle.» (EstiloMensajes, 2026-12-14: nada de «Hola, soy… vi que…»)
        $hola = EstiloMensajes::saludo($nombre);
        $herencia = RutaHerencia::aplica($lead);   // un heredero que llegó por un predio va con los mensajes de predio (2026-12-14)
        $quien = EstiloMensajes::presentacion($asesor ? ($asesor->full_name ?: $asesor->name) : null);
        $colonia = LeadResumen::colonia($lead);
        $en = $colonia ? " en {$colonia}" : '';
        $propiedad = ! empty($payload['propiedad_local_id']) ? Property::find($payload['propiedad_local_id']) : null;
        $aviso = $propiedad?->title ?? ($payload['eb_titulo'] ?? $payload['titulo_aviso'] ?? null);
        $tipo = match (true) {
            $lead->lead_tag === 'LEAD_ANALIZA_PREDIO' || $lead->form_type === 'vendedor_predio' => 'predio',
            in_array($lead->form_type, ['vendedor', 'propietario_renta'], true) => 'propietario',
            in_array($lead->form_type, ['comprador', 'arrendatario', 'easybroker', 'inmuebles24', 'interes_inmueble'], true) || $aviso => 'busca',
            default => 'otro',
        };
        if ($tipo === 'predio' && ProtocoloLeads::caso($lead) === 'predio_chico') {
            $tipo = 'predio_chico';   // terreno chico: venta como casa, no constructora (2026-12-17)
        }
        $buscando = $lead->form_type === 'arrendatario' || ($payload['eb_operacion'] ?? null) === 'renta' ? 'rentar' : 'comprar';
        $t = self::toque($lead);
        if ($t > 0 && SecuenciaPredio::aplica($lead)) {
            // El primero respeta la respuesta de la IA si ya se generó; los demás son los de su secuencia
            return $t === 1 && ! empty($payload['ai_respuesta']) ? $payload['ai_respuesta'] : SecuenciaPredio::mensaje($lead, $t, $hola, $quien, $asesor);
        }

        return match (self::toque($lead)) {
            // Lead del blog (2026-12-16): presentación tranquila, armada al momento («hace unos días» siempre cierto);
            // una respuesta propia que el asesor generó o editó con IA se respeta
            1 => PresentacionBlog::aplica($lead) && (empty($payload['ai_respuesta']) || PresentacionBlog::esSuya($payload['ai_respuesta']))
                ? PresentacionBlog::mensaje($lead, $asesor)
                : ($payload['ai_respuesta'] ?? ($herencia ? RutaHerencia::mensaje($lead, $asesor) : self::primero($hola, $quien, $tipo, $aviso, $propiedad, $payload, $en, $buscando, $asesor))),
            // Herencias: la guía "Herencia sin testamento" con liga personal (registra si la abrió)
            // Guía según su caso (GuiasLeads, 2026-12-13): con testamento, sin escrituras, quiere vender o sin testamento
            2 => $herencia ? "{$hola} {$quien} Te comparto una guía corta para tu caso: «" . (GuiasLeads::paraLead($lead)['titulo']) . "».\n" . GuiasLeads::url(GuiasLeads::paraLead($lead)['slug'], $lead) . "\n\n¿Te queda alguna duda?" : (self::segundoConGancho($hola, $quien, $propiedad, $asesor) ?? self::segundo($hola, $quien, $tipo, $aviso, $en, $buscando)),
            3 => $herencia ? "{$hola} {$quien} No quiero insistir: si por ahora no es momento de ver lo de la herencia, con un \"más adelante\" me basta. Aquí estoy cuando lo retomen." : self::tercero($hola, $quien, $tipo, $lead),
            4 => "{$hola} {$quien} Para no llenarte de mensajes, dejo tu solicitud en pausa. Si más adelante lo retomas, solo escríbeme.",
            // Herencia que ya contestó: el mensaje del paso de la ruta en que va (RutaHerencia, 2026-12-13)
            // Respuesta sugerida a lo que acaba de contestar (📥 Pegar lo que contestó, 2026-12-16)
            // Respuesta sugerida a lo que acaba de contestar (📥 Pegar lo que contestó, 2026-12-16); si se reactivó porque
            // le interesó un inmueble que le mandamos, el mensaje es de ESE inmueble (sin «vi que»)
            default => ConversacionLead::sugerenciaVigente($lead) ?? self::porClic($lead, $hola, $quien, $asesor) ?? ($herencia ? RutaHerencia::mensaje($lead, $asesor)
                : "{$hola} {$quien} Te escribo para darle seguimiento a lo que platicamos. ¿Cómo vas? ¿Seguimos con el siguiente paso?"),
        };
    }

    private static function primero(string $hola, string $quien, string $tipo, ?string $aviso, ?Property $propiedad, array $payload, string $en, string $buscando, ?User $asesor = null): string
    {
        if ($propiedad) {
            // 2026-12-04: con el gancho del inmueble y 2 horarios libres (docs/funcionalidades/ganchos-inmueble.md)
            $gancho = $propiedad->ganchosVigentes()[0]['texto'] ?? null;
            $horarios = HorariosVisita::frase($asesor, $propiedad);

            return "{$hola} {$quien} Gracias por tu interés en «{$propiedad->title}» ($" . number_format((float) $propiedad->price) . " {$propiedad->currency}). "
                . ($gancho ? rtrim($gancho, '.') . '. ' : 'Sigue disponible. ')
                . ($horarios ? "¿Te queda verlo {$horarios}?" : '¿Te gustaría visitarlo esta semana?');
        }
        if (! empty($payload['eb_titulo'])) {
            return "{$hola} {$quien} Gracias por tu interés en «{$payload['eb_titulo']}»"
                . (! empty($payload['eb_precio']) ? " ({$payload['eb_precio']}" . (($payload['eb_operacion'] ?? null) === 'renta' ? ' de renta' : '') . ')' : '')
                . '. ¿Te gustaría visitarla esta semana?';
        }
        if (! empty($payload['eb_property_id'])) {
            return "{$hola} {$quien} Gracias por tu interés en la propiedad {$payload['eb_property_id']}. Con gusto te comparto los detalles. ¿Qué estás buscando: comprar o rentar?";
        }
        if ($aviso) {
            return "{$hola} {$quien} Gracias por tu interés en «{$aviso}»" . (! empty($payload['precio']) ? " ({$payload['precio']})" : '') . '. ¿Te gustaría visitarla esta semana?';
        }

        return match ($tipo) {
            'predio_chico' => "{$hola} {$quien} Revisé tu predio{$en} con calma y te soy directo: por su tamaño, hoy no es el perfil que buscan las constructoras. La buena noticia es que casas así tienen buen mercado entre familias e inversionistas, y suelen valer más vendidas como casa. Si me compartes los metros de terreno y construcción, recámaras, baños y unas fotos, te preparo sin costo una opinión de valor preliminar. ¿Me los mandas por aquí?",
            'predio' => "{$hola} {$quien} Me llegó el análisis de tu predio{$en} que hiciste en nuestro sitio. Con una revisión de 10 minutos te confirmo lo que permite construir y qué buscan hoy las constructoras en tu zona. ¿Te marco hoy o mañana?",
            'propietario' => "{$hola} {$quien} Recibí tu solicitud sobre tu inmueble{$en}. ¿Tienes 5 minutos para platicar de él?",
            'busca' => "{$hola} {$quien} Recibí tu búsqueda para {$buscando}{$en}. ¿Te marco 5 minutos para entender bien lo que necesitas?",
            default => "{$hola} {$quien} Recibí tu solicitud. ¿En qué horario te queda bien platicar?",
        };
    }

    private static function tercero(string $hola, string $quien, string $tipo, FormSubmission $lead): string
    {
        return match ($tipo) {
            'predio', 'predio_chico', 'propietario' => "{$hola} {$quien} No quiero insistir: ¿sigues pensando en " . ($lead->form_type === 'propietario_renta' ? 'rentar' : 'vender') . " o lo dejamos para más adelante?",
            default => "{$hola} {$quien} ¿Sigues buscando o pauso tu búsqueda? Si ya lo resolviste, con un \"ya\" me basta y no te escribo más.",
        };
    }

    /** Día 3: otro gancho del inmueble (el segundo, si hay) + 2 horarios. Null si no hay gancho. */
    private static function segundoConGancho(string $hola, string $quien, ?Property $propiedad, ?User $asesor): ?string
    {
        $g = $propiedad?->ganchosVigentes() ?? [];
        if (! $g) {
            return null;
        }
        $gancho = rtrim(($g[1] ?? $g[0])['texto'], '.');
        $horarios = HorariosVisita::frase($asesor, $propiedad);

        return "{$hola} {$quien} Un dato de «{$propiedad->title}» que quizá no viste: {$gancho}. " . ($horarios ? "¿Te queda verlo {$horarios}?" : '¿Te gustaría verlo esta semana?');
    }

    private static function segundo(string $hola, string $quien, string $tipo, ?string $aviso, string $en, string $buscando): string
    {
        return match ($tipo) {
            'predio_chico' => "{$hola} {$quien} Te escribo de nuevo por tu casa{$en}: con los metros, recámaras y unas fotos te preparo sin costo una opinión de valor preliminar, para que sepas con qué cuentas. ¿Te la preparo?",
            'predio' => "{$hola} {$quien} Sobre tu predio{$en}: te puedo confirmar con la ficha oficial de zonificación qué permite construir y tus opciones. ¿Te lo mando por aquí?",
            'propietario' => "{$hola} {$quien} Te escribo de nuevo: si me compartes la dirección o los m² aproximados de tu inmueble, te preparo una opinión de valor con lo que se está vendiendo{$en}. Sin costo ni compromiso.",
            'busca' => $aviso
                ? "{$hola} {$quien} ¿Sigue en pie tu interés en «{$aviso}»? Si no te terminó de convencer, dime qué buscas (zona, recámaras, presupuesto) y te mando 3 opciones parecidas."
                : "{$hola} {$quien} Para no mandarte cualquier cosa: ¿qué es lo indispensable en lo que buscas {$buscando}{$en}? Con eso te mando 3 opciones que sí encajen.",
            default => "{$hola} {$quien} Te escribo de nuevo por tu solicitud. ¿Te queda mejor que te llame o seguimos por aquí?",
        };
    }
}
