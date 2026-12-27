<?php

namespace App\Services;

use App\Services\AI\AIManager;
use Illuminate\Support\Facades\Log;

/**
 * Clasificador de leads (formulario de contacto + portales).
 *
 * Historia (2026-07-17): usaba Gemini con key propia (GEMINI_API_KEY) que
 * nunca existió en producción, y encima Google retiró el modelo — el
 * fallback silencioso ocultó AMBAS fallas durante meses. Migrado al sistema
 * de Agentes IA del CRM (agente 'leads.classification', Admin → Agentes IA):
 * mismas keys de Anthropic que ya operan el Observatorio, y modelo editable
 * desde el panel sin tocar código.
 */
class AILeadClassifierService
{
    public const AGENT_KEY = 'leads.classification';

    /** Más que esto, la respuesta sugerida se manda acortar una vez. */
    public const MAX_CARACTERES = 420;

    /** Con gancho del inmueble cabe una frase más (saludo · inmueble · gancho · 2 horarios), 2026-12-04. */
    public const MAX_CARACTERES_GANCHO = 480;

    /** El gancho que usó la última respuesta (para medir cuál concreta citas). */
    public ?string $ultimoGancho = null;

    /** Lo que la IA entendió de la situación del lead en el último suggestReply() (se muestra al asesor). */
    public ?string $ultimaSituacion = null;

    public function __construct(private readonly AIManager $ai)
    {
    }

    /** Corre el agente y decodifica su respuesta JSON (tolerando fences ```). */
    private function runJson(string $prompt, array $override = []): ?array
    {
        $raw = $this->ai->agent(self::AGENT_KEY, $prompt, null, $override);
        $raw = trim(preg_replace('/^```(?:json)?|```$/m', '', trim($raw)));

        $result = json_decode($raw, true);
        if (! is_array($result) && preg_match('/\{.*\}/s', $raw, $m)) {
            $result = json_decode($m[0], true);   // texto antes/después del JSON
        }
        if (! is_array($result)) {
            Log::warning('AILeadClassifier: respuesta no es JSON', ['inicio' => mb_substr($raw, 0, 300), 'fin' => mb_substr($raw, -200), 'largo' => mb_strlen($raw)]);
        }

        return is_array($result) ? $result : null;
    }

    /**
     * Classify a contact form submission.
     *
     * Returns array:
     *   is_spam    bool
     *   category   string  vendedor|comprador|desarrollador|arrendador|arrendatario|otro
     *   urgency    string  alta|media|baja
     *   summary    string  One-line summary in Spanish
     *   spam_reason string|null
     */
    public function classify(array $data): array
    {
        $default = [
            'is_spam'     => false,
            'category'    => 'otro',
            'urgency'     => 'media',
            'summary'     => '',
            'spam_reason' => null,
        ];

        $prompt = $this->buildPrompt($data);

        try {
            $result = $this->runJson($prompt);

            if (! is_array($result)) {
                return $default;
            }

            return [
                'is_spam'     => (bool) ($result['is_spam'] ?? false),
                'category'    => $result['category'] ?? 'otro',
                'urgency'     => $result['urgency'] ?? 'media',
                'summary'     => $result['summary'] ?? '',
                'spam_reason' => $result['spam_reason'] ?? null,
            ];

        } catch (\Throwable $e) {
            Log::warning('AILeadClassifier: exception', ['error' => $e->getMessage()]);
            return $default;
        }
    }

    /**
     * Clasifica un lead de portal (EasyBroker/Inmuebles24): quién es y qué
     * tan caliente viene, con el contexto de la propiedad por la que preguntó.
     *
     * Returns:
     *   ok          bool    la IA respondió (false → usar heurística)
     *   rol         string  comprador|inquilino|broker_colaboracion|spam|otro
     *   temperatura string  hot|warm|cold
     *   resumen     string  una línea en español
     */
    public function classifyPortalLead(array $data): array
    {
        $default = ['ok' => false, 'rol' => 'otro', 'temperatura' => 'warm', 'resumen' => ''];

        $nombre    = $data['nombre'] ?? '';
        $email     = $data['email'] ?? '';
        $mensaje   = $data['mensaje'] ?? '';
        $portal    = $data['portal'] ?? 'EasyBroker';
        $propiedad = $data['propiedad'] ?? 'desconocida';

        $prompt = <<<PROMPT
Eres el clasificador de leads de Home del Valle, inmobiliaria boutique en Benito Juárez, CDMX.
Este contacto llegó desde un portal inmobiliario preguntando por una propiedad publicada.
Responde SOLO con JSON válido, sin texto adicional.

Portal de origen: {$portal}
Propiedad por la que preguntó: {$propiedad}
Nombre: {$nombre}
Email: {$email}
Mensaje: {$mensaje}

Reglas:
- rol:
  - "comprador": persona interesada en comprar la propiedad (o propiedades en venta).
  - "inquilino": persona interesada en rentar para vivir.
  - "broker_colaboracion": OTRO asesor/broker/inmobiliaria preguntando por colaboración, comisión compartida, o que dice tener un cliente. Pistas: "colega", "comparten comisión", "tengo cliente", "soy asesor", correo de otra inmobiliaria, tono profesional de intermediario.
  - "spam": ofrece servicios (marketing, créditos, seguros...), mensaje sin sentido o sin relación con la propiedad.
  - "otro": no se puede determinar.
  - Si la propiedad es de venta y el mensaje no dice lo contrario, asume "comprador"; si es de renta, "inquilino".
- temperatura:
  - "hot": quiere visitar/agendar, menciona fechas, forma de pago, urgencia, o preguntas muy específicas de la operación.
  - "warm": interés claro pero genérico ("¿sigue disponible?", "más información").
  - "cold": muy vago, solo curiosidad, o rol spam/broker_colaboracion.
- resumen: máximo 15 palabras en español, qué quiere este contacto. Ej: "Quiere visitar el depto de Narvarte esta semana, pagaría de contado".
- respuesta: el primer mensaje de WhatsApp listo para enviar a este contacto.
{$this->reglasDeRespuesta()}
  - Si rol es "spam", respuesta vacía "". Si es "broker_colaboracion", responde cordial preguntando qué busca su cliente (zona, presupuesto) y menciona que colaboramos con esquema de comisión compartida.

Responde únicamente con este JSON:
{"rol": "string", "temperatura": "string", "resumen": "string", "respuesta": "string"}
PROMPT;

        try {
            $result = $this->runJson($prompt);
            if (! is_array($result) || empty($result['rol'])) {
                return $default;
            }

            $rol  = in_array($result['rol'], ['comprador', 'inquilino', 'broker_colaboracion', 'spam', 'otro']) ? $result['rol'] : 'otro';
            $temp = in_array($result['temperatura'] ?? '', ['hot', 'warm', 'cold']) ? $result['temperatura'] : 'warm';

            return [
                'ok'          => true,
                'rol'         => $rol,
                'temperatura' => $temp,
                'resumen'     => mb_substr((string) ($result['resumen'] ?? ''), 0, 160),
                'respuesta'   => trim((string) ($result['respuesta'] ?? '')),
            ];
        } catch (\Throwable $e) {
            Log::warning('AILeadClassifier: portal lead exception', ['error' => $e->getMessage()]);
            return $default;
        }
    }

    /**
     * Reglas de redacción compartidas (tono de la ficha de marca —
     * docs/posicionamiento-marca.md — y política de seguimiento del manual).
     */
    /**
     * El inmueble del que pidió informes, con su gancho y 2 horarios libres (docs/funcionalidades/ganchos-inmueble.md).
     * "Debajo del mercado" solo si el Observatorio lo respalda; nunca se inventa.
     *
     * @return array{0: string, 1: ?string} [bloque para el prompt, gancho usado]
     */
    private function bloqueInmueble(\App\Models\FormSubmission $lead, bool $yaContesto): array
    {
        $p = \App\Support\LeadMovil::inmueble($lead);
        if (! $p) {
            return ['', null];
        }
        $renta = in_array($p->operation_type, ['rental', 'temporary_rental'], true);
        $precio = \App\Services\InteresadosService::precio($p);
        $mercado = \App\Support\PropiedadLista::mercado($p);
        $ganchos = $p->ganchosVigentes();
        // Toque 2+ sin respuesta: otro gancho para no repetir el mismo mensaje
        $gancho = $ganchos[min((int) $lead->unanswered_attempts, max(0, count($ganchos) - 1))]['texto'] ?? null;
        $asesorUser = $lead->assigned_to ? \App\Models\User::find($lead->assigned_to) : auth()->user();
        $horarios = \App\Support\HorariosVisita::frase($asesorUser, $p);
        $lineas = array_filter([
            'INMUEBLE DEL QUE PIDIÓ INFORMES (usa estos datos reales, no inventes otros):',
            '- ' . $p->title . ($p->colony ? " · {$p->colony}" : ''),
            '- ' . ($renta ? 'Renta' : 'Venta') . ($precio > 0 ? ': $' . number_format($precio) . ($renta ? ' al mes' : '') : ''),
            $p->bedrooms ? "- {$p->bedrooms} recámaras" : null,
            in_array($p->status, ['available', 'reserved'], true) ? '- Disponible' . ($p->status === 'reserved' ? ' (apartado: dile que hay lista de espera)' : '') : '- YA NO está disponible: no lo ofrezcas; ofrece opciones parecidas.',
            $mercado && $mercado['texto'] === 'Abajo del mercado' ? '- PRECIO: está DEBAJO del promedio de su zona según nuestro Observatorio (puedes decirlo: "debajo del promedio de la zona").'
                : '- PRECIO vs mercado: NO afirmes que está debajo del mercado (no hay dato que lo respalde).',
            $gancho ? "- GANCHO (la razón para venir a verlo YA; úsalo tal cual, sin exagerar ni agregar cifras): {$gancho}" : null,
            $horarios ? "- HORARIOS LIBRES PARA PROPONER LA VISITA: {$horarios}" : null,
        ]);
        $como = $gancho
            ? 'ESTE LEAD PIDIÓ INFORMES DE UN INMUEBLE CONCRETO: aquí sí, el objetivo del mensaje es CONCRETAR LA VISITA. Estructura (máximo 4 frases): (1) saludo + quién eres + agradece su solicitud y nombra el inmueble, (2) el GANCHO (uno solo)' . ($mercado && $mercado['texto'] === 'Abajo del mercado' ? ' y, si cabe, que su precio está debajo del promedio de la zona' : '') . ', (3) cierra proponiendo la visita con los 2 HORARIOS LIBRES como opciones ("¿te queda … o …?"). Esa es tu única pregunta.'
            : 'ESTE LEAD PIDIÓ INFORMES DE UN INMUEBLE CONCRETO: el objetivo es concretar la visita. Cierra proponiendo los 2 HORARIOS LIBRES como opciones ("¿te queda … o …?").';
        if ($yaContesto) {
            $como .= ' (Ya contestó: no te vuelvas a presentar; si ya hay visita agendada, no propongas otra.)';
        }

        return [implode("\n", $lineas) . "\n" . $como . "\nEjemplo del tono que le gusta al equipo (no lo copies; es más largo de lo permitido): «Recibimos tu solicitud para conocer este estupendo departamento en Vértiz. Es una excelente oportunidad: su precio está debajo del promedio de la zona y además aplica el programa de Jornada Notarial, con descuentos en los honorarios de escrituración.»", $gancho];
    }

    private function reglasDeRespuesta(): string
    {
        return <<<'REGLAS'
  - EL PRIMER MENSAJE NO VENDE. Primero entiende en qué situación está la persona y dale lo que vino a buscar (orientación, un dato útil, una respuesta a su duda). La venta llega sola cuando confía; si se siente presionado, no contesta. Si recibes un bloque SITUACIÓN DEL LEAD, síguelo: dice qué hizo, qué busca, qué darle y qué evitar.
  - Tono Home del Valle: técnico pero cercano, boutique — nunca suena a portal masivo ni a vendedor insistente. Siempre de "tú" (nunca "usted", "le comparto" ni "sus órdenes") — EXCEPCIÓN: si el PROCEDIMIENTO DEL EQUIPO pide "usted" (respondió una carta al propietario), todo el mensaje va de usted, pero sin caer en modismos o jerga informal tipo "te late", "no manches", "va que va", "órale" — en vez de "¿te late?" escribe "¿te interesa?" o "¿te gustaría?". Tú cercano y profesional, no "cuate".
  - Habla SIEMPRE en primera persona singular. El saludo y la presentación ya vienen dados en «EMPIEZA EXACTAMENTE con»: no los repitas ni agregues «soy…» — NUNCA "somos de Home del Valle" ni nombres inventados.
  - Si hay OBSERVACIONES INTERNAS del asesor, úsalas para afinar la respuesta (son contexto privado, no las cites textual): si señalan que el requerimiento es difícil o ambiguo, pide con honestidad la precisión que falta para buscar bien, sin prometer de más.
  - CORTO: es un desconocido escribiendo por WhatsApp y un mensaje largo no se lee. Máximo 3 frases cortas (unos 300 caracteres, nunca más de 400), sin párrafos ni explicaciones: el detalle va en la llamada. Estructura: (1) saludo + quién eres + de dónde viene el mensaje, (2) UNA sola idea útil, (3) UNA sola pregunta al final. Nunca dos preguntas.
  - Español de México, sin emojis.
  - No finjas una conversación que no hubo: si no te ha escrito, nunca "por lo que me cuentas", "como me comentaste" ni parecidos — llenó un formulario o usó una herramienta del sitio, dilo así.
  - Nunca le repitas lo que ya vio en pantalla (cifras de una calculadora, su análisis) como si fuera nuevo: úsalo para hablarle de SU caso.
  - Menciona la propiedad o lo que busca CON los datos reales dados (operación, precio, zona). NUNCA inventes datos, precios ni disponibilidad que no te dieron.
  - ANTES de elegir la pregunta calificadora, revisa el brief completo: si el dato que ibas a preguntar YA viene contestado ahí (ej. ya dio el timing, el motivo, la forma de pago), NO lo vuelvas a preguntar — se ve como que no leíste su formulario. Usa ese dato para avanzar en vez de repetirlo, y pregunta lo que de verdad falta.
  - Incluye UNA pregunta fácil de contestar, la que de verdad haga falta para avanzar (si hay SITUACIÓN DEL LEAD, usa la pregunta que sugiere) (compra: forma de pago o tiempos, si no vienen ya en el brief; renta —busca vivir—: fecha de mudanza o garantía; vendedor: motivo o tiempos). Esta regla NO aplica a propietario_renta, que tiene su propia estructura (ver abajo).
  - Si el contacto busca opciones (brief de compra o renta), promete el proceso real: "te comparto 3-5 opciones curadas en máximo 72 horas".
  - Ofrece la "opinión de valor gratuita" (JAMÁS digas "valuación gratuita") SOLO a quien pidió saber cuánto vale o ya decidió vender. A quien está resolviendo una herencia, explorando o "solo quiere saber", NO: dale orientación y deja la puerta abierta.
  - Para propietario_renta (propietario que quiere poner su inmueble en renta) el primer mensaje NO pide datos de entrada — da valor primero, pide después. Dentro del límite de 3 frases: preséntate con algo que dé confianza (presencia en su zona), ofrécele ayuda para rentarlo bien y pregúntale si le gustaría recibir la propuesta de servicios. La dirección exacta y demás datos para dar de alta el inmueble se piden DESPUÉS, en cuanto conteste mostrando interés — nunca en este primer mensaje.
  - Cierra invitando a la acción concreta (visita, llamada breve, o confirmar un dato). Si recibes PROCEDIMIENTO DEL EQUIPO, el cierre propone EXACTAMENTE el siguiente paso que marca su «Objetivo de este contacto» (y si es una visita, con los 2 HORARIOS LIBRES como opciones).
  - Sin placeholders tipo [nombre] ni corchetes: texto final listo para enviar.
REGLAS . "\n" . \App\Support\EstiloMensajes::reglasIA();
    }

    /**
     * Redacta la primera respuesta de WhatsApp para CUALQUIER lead del CRM
     * (formularios del sitio o portales) usando todo su contexto. Devuelve
     * null si la IA no responde.
     */
    public function suggestReply(\App\Models\FormSubmission $lead, ?string $asesor = null, ?string $ajuste = null): ?string
    {
        $payload = $lead->payload ?? [];

        // Contexto legible del brief (se omiten claves internas)
        $brief = collect($payload)
            ->except(['eb_request_id', 'eb_contact_id', 'ai_rol', 'ai_resumen', 'ai_respuesta', 'posible_broker', 'propiedad_local_id', 'eb_url', 'fecha_en_easybroker'])
            ->filter(fn ($v) => is_scalar($v) && $v !== '' && $v !== null)
            ->map(fn ($v, $k) => str_replace('_', ' ', $k) . ': ' . (is_array($v) ? implode(', ', $v) : $v))
            ->implode("\n");

        $tipos = [
            'vendedor'          => 'propietario que quiere vender su propiedad (pidió opinión de valor)',
            'vendedor_predio'   => 'propietario de predio interesado en vender a desarrolladora',
            'comprador'         => 'persona buscando comprar (dejó su brief de búsqueda)',
            'arrendatario'      => 'persona buscando rentar para vivir (dejó su brief)',
            'propietario_renta' => 'propietario que quiere poner su inmueble en renta',
            'easybroker'        => 'contacto de portal inmobiliario preguntando por una propiedad publicada',
            'inmuebles24'       => 'contacto de portal inmobiliario preguntando por una propiedad publicada',
            'interes_inmueble'  => 'persona que preguntó por un inmueble publicado en nuestro sitio',
            'contacto'          => 'consulta general del sitio',
            'b2b'               => 'desarrollador/inversionista con brief de inversión',
        ];
        $tipo = $tipos[$lead->form_type] ?? 'contacto del sitio';

        $nombre = \App\Support\LeadSituacion::nombreReal($lead) ?? '(no dejó nombre)';
        $yaContesto = $lead->responded_at && (int) $lead->unanswered_attempts === 0;
        // Lead del blog, primer mensaje (2026-12-16): la presentación tranquila de Alejandro, sin IA (PresentacionBlog).
        // «Otra versión» / «Más corto» sí pasan por la IA, con esa presentación como modelo.
        $presentacion = ! $yaContesto && \App\Support\PresentacionBlog::aplica($lead) ? \App\Support\PresentacionBlog::mensaje($lead, $asesor) : null;
        if ($presentacion !== null && ! $ajuste) {
            $s = \App\Support\LeadSituacion::para($lead);
            $this->ultimaSituacion = trim($s['hizo'] . ' ' . $s['busca']);
            $this->ultimoGancho = null;

            return $presentacion;
        }
        $situacion = \App\Support\LeadSituacion::texto($lead);
        $porPedir = collect(\App\Support\LeadSituacion::datosPorPedir($lead))->map(fn ($d) => "- {$d['dato']}: {$d['como']}")->implode("\n") ?: '- (ninguno: ya tenemos lo básico)';
        // Lo que se ha dicho por WhatsApp (📥 Pegar lo que contestó, 2026-12-16): la IA responde a su último mensaje
        $conversacion = \App\Support\ConversacionLead::textoParaIA($lead);
        $momento = $yaContesto
            ? 'YA CONTESTÓ antes: redacta el SIGUIENTE mensaje de la conversación. NO te vuelvas a presentar ni digas de dónde viene el mensaje (eso ya pasó): responde a lo que dijo (' . ($conversacion !== '' ? 'ver CONVERSACIÓN' : 'ver observaciones') . '), da UNA idea útil y '
                . (\App\Support\RutaHerencia::aplica($lead) ? 'haz la pregunta que marca la RUTA DE HERENCIA.' : 'pide UNO de los DATOS POR CONSEGUIR (el primero de la lista) de la forma que se indica.')
                . ($conversacion !== '' ? ' Máximo 400 caracteres.' : ' Máximo 250 caracteres.')
            : 'Es el PRIMER mensaje: NO pidas datos (ni nombre, ni correo, ni dirección). Preséntate, di de dónde viene el mensaje, una idea útil y una sola pregunta.';
        // Saludo y presentación de persona, no de plantilla (EstiloMensajes, 2026-12-14): «Buenas tardes, Ana. Te saluda …»
        $usted = \App\Support\ProtocoloLeads::caso($lead) === 'predio_carta' || ! empty($payload['carta']);
        $nombrePila = \App\Support\LeadSituacion::nombreReal($lead);
        $saludo = $yaContesto
            ? \App\Support\EstiloMensajes::saludo($nombrePila) . ($usted ? ' Gracias por su respuesta.' : ' Gracias por tu respuesta.')
            : \App\Support\EstiloMensajes::inicio($nombrePila, $asesor, $usted);

        $lineaAsesor = $asesor ? "Asesor que enviará el mensaje: {$asesor}" : 'Asesor que enviará el mensaje: (no especificado)';
        $lineaNotas  = trim((string) $lead->notes) !== ''
            ? "OBSERVACIONES INTERNAS del asesor sobre este lead:\n{$lead->notes}"
            : 'OBSERVACIONES INTERNAS del asesor: (ninguna)';
        // Inmueble que pidió + gancho + "debajo de mercado" solo si el Observatorio lo respalda + 2 horarios (2026-12-04)
        [$bloqueInmueble, $this->ultimoGancho] = $this->bloqueInmueble($lead, $yaContesto);
        // Visita de diagnóstico de un predio / visita de opinión de valor: 2 horarios libres del asesor (procedimiento)
        if ($bloqueInmueble === '' && in_array(\App\Support\ProtocoloLeads::caso($lead), ['predio_vende', 'predio_analiza', 'predio_carta', 'vendedor'], true)) {
            $asesorUser = $lead->assigned_to ? \App\Models\User::find($lead->assigned_to) : auth()->user();
            if ($h = \App\Support\HorariosVisita::frase($asesorUser)) {
                $bloqueInmueble = "HORARIOS LIBRES PARA PROPONER LA VISITA (si el objetivo es una visita, ofrécelos como opciones): {$h}";
            }
        }
        $conGancho = $this->ultimoGancho !== null;
        // Solo dejó correo (portales): el mensaje va por CORREO y su objetivo es que te escriba por WhatsApp (2026-12-04)
        if (! \App\Support\LeadResumen::tel10($lead->phone) && \App\Support\LeadResumen::correoReal($lead->email)) {
            $conGancho = true;   // por correo cabe una frase más
            $lineaNotas .= "\n\nCANAL: este lead SOLO dejó su correo, así que el mensaje va por CORREO (no WhatsApp). Mismo tono y estructura; "
                . 'al final, después de la pregunta, agrega una frase corta invitándolo a escribirte por WhatsApp "con el botón de abajo" para coordinar más rápido. NUNCA escribas un número de teléfono.';
        }
        if ($presentacion !== null) {
            $conGancho = true;   // la presentación es más larga que un mensaje normal
            $lineaNotas .= "\n\nPRESENTACIÓN TRANQUILA (decisión de Alejandro para leads del blog): no vendas ni propongas cita; preséntate, di cuándo y dónde dejó sus datos, ponte a sus órdenes y termina con UNA pregunta suave. Usa este mensaje como modelo de tono y estructura (puedes variar las palabras):\n{$presentacion}";
        }
        // Estilo aprendido de cómo corrige quien firma (2026-12-27, EstiloRespuestas): reglas + 2 mensajes reales suyos
        $firma = \App\Support\LeadResumen::responsable($lead) ?? auth()->user();
        if ($estilo = rescue(fn () => \App\Support\EstiloRespuestas::paraPrompt($firma, \App\Support\ProtocoloLeads::caso($lead)), '', false)) {
            $lineaNotas .= "\n\n{$estilo}";
        }
        // App del celular (2026-12-04): "Otra versión" / "Más corto" sobre la respuesta anterior
        if ($ajuste) {
            $lineaNotas .= "\n\nAJUSTE QUE PIDE EL ASESOR: {$ajuste}";
        }

        $prompt = <<<PROMPT
Eres el asistente comercial de Home del Valle, inmobiliaria boutique de Benito Juárez, CDMX.
Redacta un mensaje de WhatsApp para este lead. Responde SOLO con JSON válido.

MOMENTO: {$momento}
EMPIEZA EXACTAMENTE con: «{$saludo}»

Primero piensa en qué situación está esta persona y qué vino a buscar; luego escribe el mensaje que le da eso.

Tipo de lead: {$tipo}
Nombre: {$nombre}
{$lineaAsesor}
Datos que dejó:
{$brief}

SITUACIÓN DEL LEAD (armada por el CRM con lo que hizo en el sitio):
{$situacion}

{$bloqueInmueble}

{$conversacion}

DATOS POR CONSEGUIR para su perfil (de uno en uno, nunca como interrogatorio):
{$porPedir}

{$lineaNotas}

Reglas:
{$this->reglasDeRespuesta()}

Responde únicamente con este JSON (dentro de los textos NO uses comillas dobles: usa «» si necesitas citar):
{"situacion": "1 o 2 frases para el asesor: en qué situación está y qué busca de verdad", "respuesta": "string"}
PROMPT;

        try {
            // El razonamiento cuenta en max_tokens: con 1024 (lo del clasificador) la respuesta con situación
            // + datos por pedir salía cortada a media frase (2026-12-02). Solo esta llamada sube el límite.
            $result = $this->runJson($prompt, ['max_tokens' => 3000]);
            $texto  = trim((string) ($result['respuesta'] ?? ''));
            // Corto o no se lee (decisión de Alejandro 2026-12-02): si se pasó, una sola vuelta para acortarlo.
            $max = $conGancho ? self::MAX_CARACTERES_GANCHO : self::MAX_CARACTERES;
            // Una fórmula de spam («vi que», «espero que estés bien»…): una vuelta para corregirla (2026-12-14)
            if (($mala = \App\Support\EstiloMensajes::prohibida($texto)) !== null) {
                $limpio = $this->runJson($prompt . "\n\nTu versión anterior usa «{$mala}», que suena a mensaje automático:\n{$texto}\n\n"
                    . 'Reescríbela sin esa fórmula ni otras parecidas, con el mismo saludo y el mismo contenido, como lo escribiría una persona.', ['max_tokens' => 3000]);
                $texto = trim((string) ($limpio['respuesta'] ?? '')) ?: $texto;
            }
            // Termina con la pregunta (2026-12-14): si cerró con una frase después de ella, una vuelta para reacomodar
            if ($texto !== '' && ! $yaContesto && ! \App\Support\EstiloMensajes::terminaConPregunta($texto)) {
                $orden = $this->runJson($prompt . "\n\nTu versión anterior no termina con la pregunta:\n{$texto}\n\n"
                    . 'Reacomódala: el ofrecimiento de ayuda va antes y el mensaje termina con UNA pregunta abierta, sin nada después.', ['max_tokens' => 3000]);
                $texto = trim((string) ($orden['respuesta'] ?? '')) ?: $texto;
            }
            if (mb_strlen($texto) > $max) {
                $corto = $this->runJson($prompt . "\n\nTu versión anterior quedó demasiado larga (" . mb_strlen($texto) . " caracteres):\n{$texto}\n\n"
                    . ($conGancho ? 'Reescríbela en máximo 420 caracteres: mismo saludo, el inmueble, el GANCHO y los 2 horarios.' : 'Reescríbela en máximo 300 caracteres: mismo saludo, de dónde viene, una idea útil y UNA pregunta.'), ['max_tokens' => 3000]);
                $texto = trim((string) ($corto['respuesta'] ?? '')) ?: $texto;
                $result['situacion'] = $result['situacion'] ?? ($corto['situacion'] ?? null);
            }
            $this->ultimaSituacion = trim((string) ($result['situacion'] ?? '')) ?: null;

            return $texto !== '' ? $texto : null;
        } catch (\Throwable $e) {
            Log::warning('AILeadClassifier: suggestReply exception', ['error' => $e->getMessage()]);

            return null;
        }
    }

    private function buildPrompt(array $data): string
    {
        $name    = $data['name'] ?? '';
        $email   = $data['email'] ?? '';
        $phone   = $data['phone'] ?? '';
        $message = $data['message'] ?? '';

        return <<<PROMPT
Eres un clasificador de leads para una inmobiliaria boutique en Ciudad de México (Colonia del Valle, Benito Juárez).
Analiza este formulario de contacto y responde SOLO con JSON válido, sin texto adicional.

Nombre: {$name}
Email: {$email}
Teléfono: {$phone}
Mensaje: {$message}

Reglas:
- is_spam = true si: ofrece servicios externos (SEO, diseño, créditos, seguros, limpieza, etc.), mensaje sin sentido, email de dominio sospechoso, o claramente no es un cliente inmobiliario.
- category: "vendedor" (quiere vender propiedad), "comprador" (quiere comprar), "desarrollador" (proyecto de desarrollo), "arrendador" (quiere rentar su propiedad), "arrendatario" (busca renta), "otro".
- urgency: "alta" (menciona fecha límite, urgencia, ya decidido), "media" (interés claro sin urgencia), "baja" (solo curiosidad o muy vago).
- summary: máximo 15 palabras en español describiendo el lead. Vacío si es spam.
- spam_reason: razón breve si is_spam = true, null si no es spam.

Responde únicamente con este JSON:
{"is_spam": bool, "category": "string", "urgency": "string", "summary": "string", "spam_reason": "string|null"}
PROMPT;
    }
}
