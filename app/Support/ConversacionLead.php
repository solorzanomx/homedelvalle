<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Models\User;
use App\Services\AI\AIManager;
use Illuminate\Support\Facades\Log;

/**
 * «📥 Pegar lo que contestó» (2026-12-16, docs/funcionalidades/leads-seguimiento.md). Alejandro: «ir pegando las respuestas
 * del WhatsApp, y llenando con lo que conteste en la ruta; al guardar, poder generar la siguiente respuesta con IA».
 *
 *  1. Lo que contestó queda en su historial como «Contestó — 💬 «…»» (LeadSeguimiento::registrar 'contesto').
 *  2. La IA (Haiku, barato: solo lee y extrae) anota lo que dijo: en herencias, la ruta (`RutaHerencia::DATOS` e intención);
 *     en los demás, colonia / presupuesto / para cuándo / recámaras / nombre. SOLO llena lo vacío; nunca cambia lo anotado.
 *  3. La siguiente respuesta sale de `suggestReply` con la conversación completa (`textoParaIA`) y queda como sugerencia
 *     vigente (`payload.ai_respuesta` + `ai_respuesta_tras_respuesta`) hasta que vuelva a contestar.
 * Lo que le mandas por WhatsApp desde el CRM o la app queda con su texto («Le escribí por WhatsApp — «…»»), así la IA ve
 * ambos lados. Nada se envía solo.
 */
class ConversacionLead
{
    /** Datos del caso que se toman de lo que contestó (leads que no son herencia). */
    public const DATOS_CASO = [
        'colonia' => 'colonia o zona del inmueble (o donde busca)',
        'presupuesto' => 'presupuesto o precio que menciona, como lo dijo',
        'para_cuando' => 'para cuándo lo quiere (vender, comprar, rentar, mudarse)',
        'recamaras' => 'recámaras',
        'tipo_inmueble' => 'tipo de inmueble (departamento, casa, terreno, local…)',
    ];

    /** Guarda su respuesta, llena lo que se pueda y deja la siguiente respuesta sugerida. @return array{anoto: string[], respuesta: ?string} */
    public static function registrar(FormSubmission $lead, string $texto, ?User $user): array
    {
        $texto = trim($texto);
        LeadSeguimiento::registrar($lead, 'contesto', '💬 «' . $texto . '»', $user);
        $lead->refresh();

        $anoto = self::extraer($lead, $texto, $user);
        $lead->refresh();

        $ia = app(\App\Services\AILeadClassifierService::class);
        $asesor = LeadResumen::responsable($lead) ?? $user;
        $respuesta = $ia->suggestReply($lead, $asesor ? ($asesor->full_name ?: $asesor->name) : null);
        if ($respuesta) {
            $p = $lead->payload ?? [];
            $p['ai_respuesta'] = $respuesta;
            $p['ai_respuesta_tras_respuesta'] = now()->toDateTimeString();
            $p['ai_situacion'] = $ia->ultimaSituacion ?? ($p['ai_situacion'] ?? null);
            $lead->payload = $p;
            $lead->saveQuietly();
        }

        return ['anoto' => $anoto, 'respuesta' => $respuesta];
    }

    /** La respuesta sugerida a su último mensaje, si sigue vigente (contestó y aún no le escribimos de nuevo). */
    public static function sugerenciaVigente(FormSubmission $lead): ?string
    {
        $p = $lead->payload ?? [];
        if (empty($p['ai_respuesta_tras_respuesta']) || empty($p['ai_respuesta']) || (int) $lead->unanswered_attempts > 0) {
            return null;
        }

        return $p['ai_respuesta'];
    }

    /** Los últimos mensajes de ida y vuelta (lo que le mandamos con texto y lo que contestó), del más viejo al más nuevo. */
    public static function mensajes(FormSubmission $lead, int $max = 12): array
    {
        return Interaction::where('form_submission_id', $lead->id)->whereIn('outcome', ['contesto', 'whatsapp_enviado'])
            ->latest('id')->limit($max)->get(['outcome', 'description', 'created_at'])->reverse()
            ->map(function (Interaction $i) {
                $t = self::texto((string) $i->description);

                return $t === null ? null : ['quien' => $i->outcome === 'contesto' ? 'el' : 'nosotros', 'texto' => $t, 'fecha' => $i->created_at];
            })->filter()->values()->all();
    }

    /** El texto del mensaje dentro de «Contestó — 💬 «…»» / «Le escribí por WhatsApp — «…»»; null si no lo trae. */
    public static function texto(string $descripcion): ?string
    {
        return preg_match('/—\s*(?:💬\s*)?«(.*)»\s*$/us', $descripcion, $m) ? trim($m[1]) : null;
    }

    /** Bloque para el prompt de la respuesta con IA. '' si no hay conversación registrada. */
    public static function textoParaIA(FormSubmission $lead): string
    {
        $m = self::mensajes($lead);
        if (! $m) {
            return '';
        }
        $l = ['CONVERSACIÓN POR WHATSAPP (del más viejo al más nuevo; responde a SU ÚLTIMO mensaje, sin repetir lo que ya le dijimos ni volver a preguntar lo que ya contestó):'];
        foreach ($m as $x) {
            $l[] = ($x['quien'] === 'el' ? 'ÉL/ELLA' : 'NOSOTROS') . ' (' . $x['fecha']->format('d/m H:i') . '): ' . $x['texto'];
        }
        if (DesgloseSucesion::disponible($lead)) {
            $l[] = 'Si pregunta CUÁNTO CUESTA la sucesión: no des cifras en el texto; dile que le compartes el desglose con los números de su caso (el asesor pega la liga aparte) y que el monto exacto lo cotiza el notario. Lo que cobremos nosotros por coordinarlo nunca va en el mensaje.';
        }
        $l[] = 'Si en su mensaje cuenta algo difícil (un fallecimiento, una enfermedad, un problema familiar), empieza reconociéndolo con una frase sencilla y humana, sin dramatizar.';

        return implode("\n", $l);
    }

    /** La IA lee lo que contestó y llena SOLO lo vacío. Devuelve lo que anotó, en palabras. */
    public static function extraer(FormSubmission $lead, string $texto, ?User $user): array
    {
        $herencia = RutaHerencia::aplica($lead);
        $p = $lead->payload ?? [];
        if ($herencia) {
            $ya = RutaHerencia::datos($lead);
            $campos = ['intencion' => ['dato' => '¿Qué quieren hacer con la propiedad?', 'opciones' => RutaHerencia::INTENCIONES]] + RutaHerencia::DATOS;
            $vacios = array_filter($campos, fn ($def, $k) => $k === 'intencion' ? RutaHerencia::intencion($lead) === null : ! isset($ya[$k]), ARRAY_FILTER_USE_BOTH);
            $lista = collect($vacios)->map(fn ($def, $k) => "- {$k}: {$def['dato']} Valores posibles: " . collect($def['opciones'])->map(fn ($t, $v) => "\"{$v}\" ({$t})")->implode(', '))->implode("\n");
        } else {
            $vacios = array_filter(self::DATOS_CASO, fn ($d, $k) => empty($p[$k]) && ! ($k === 'colonia' && LeadResumen::colonia($lead)), ARRAY_FILTER_USE_BOTH);
            if (! LeadSituacion::nombreReal($lead)) {
                $vacios['nombre'] = 'su nombre, si lo dice';
            }
            $lista = collect($vacios)->map(fn ($d, $k) => "- {$k}: {$d} (texto corto, como lo dijo)")->implode("\n");
        }
        if (! $vacios) {
            return [];
        }

        $prompt = "Lee la respuesta que un cliente le mandó por WhatsApp a una inmobiliaria y extrae SOLO lo que dice de forma clara.\n\n"
            . "Su mensaje:\n«{$texto}»\n\nCampos (si el mensaje no lo dice claramente, NO lo incluyas; nunca adivines):\n{$lista}\n\n"
            . ($herencia ? "Ejemplos: «mi papá falleció hace 18 años» → fallecio \"mas_10\"; «somos mi mamá, 2 hermanas, un hermano y yo» → herederos \"5\" y conyuge \"si\"; «una tiene síndrome de Down» → discapacidad \"si\"; «no dejó testamento» → testamento \"no\". Usa exactamente los valores posibles.\n\n" : '')
            . 'Responde SOLO con JSON: {"campo": "valor", ...} (objeto vacío {} si no dice nada útil).';

        try {
            $raw = app(AIManager::class)->agent(\App\Services\AILeadClassifierService::AGENT_KEY, $prompt, null,
                ['model' => config('ai.anthropic.vision_model', 'claude-haiku-5-5'), 'max_tokens' => 1500, '_service' => 'leads.conversacion']);
            $raw = trim(preg_replace('/^```(?:json)?|```$/m', '', trim($raw)));
            $r = json_decode($raw, true) ?? (preg_match('/\{.*\}/s', $raw, $m) ? json_decode($m[0], true) : null);
        } catch (\Throwable $e) {
            Log::warning('ConversacionLead: extraer', ['error' => $e->getMessage()]);

            return [];
        }
        if (! is_array($r)) {
            return [];
        }

        return $herencia ? self::guardarRuta($lead, $r, $vacios, $user) : self::guardarCaso($lead, $r, $vacios, $user);
    }

    private static function guardarRuta(FormSubmission $lead, array $r, array $vacios, ?User $user): array
    {
        $p = $lead->payload ?? [];
        $ruta = (array) ($p['ruta_herencia'] ?? []);
        $anoto = [];
        foreach ($vacios as $k => $def) {
            $v = isset($r[$k]) ? (string) $r[$k] : null;
            if ($v === null || ! isset($def['opciones'][$v])) {
                continue;   // solo valores válidos
            }
            if ($k === 'intencion') {
                $p['intencion_inmueble'] = $v;
            } else {
                $ruta['datos'][$k] = $v;
            }
            $anoto[] = rtrim($def['dato'], '?') . ': ' . mb_strtolower($def['opciones'][$v]);
        }
        if ($anoto) {
            $p['ruta_herencia'] = $ruta;
            $lead->payload = $p;
            $lead->saveQuietly();
            LeadSeguimiento::nota($lead, '🧭 La IA anotó en la ruta lo que contestó: ' . str_replace('¿', '', implode(' · ', $anoto)) . '.', $user);
        }

        return array_map(fn ($a) => str_replace('¿', '', $a), $anoto);
    }

    private static function guardarCaso(FormSubmission $lead, array $r, array $vacios, ?User $user): array
    {
        $p = $lead->payload ?? [];
        $anoto = [];
        foreach ($vacios as $k => $d) {
            $v = trim((string) ($r[$k] ?? ''));
            if ($v === '' || mb_strlen($v) > 120) {
                continue;
            }
            if ($k === 'nombre') {
                $lead->full_name = $v;
            } else {
                $p[$k] = $v;
            }
            $anoto[] = ucfirst(explode(' (', $d)[0]) . ': ' . $v;
        }
        if ($anoto) {
            $lead->payload = $p;
            $lead->saveQuietly();
            LeadSeguimiento::nota($lead, '📋 La IA anotó lo que contestó: ' . implode(' · ', $anoto) . '.', $user);
        }

        return $anoto;
    }
}
