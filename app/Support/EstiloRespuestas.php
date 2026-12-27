<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Models\User;
use App\Services\AI\AIManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * La respuesta sugerida aprende de cómo la corrige cada asesor (2026-12-27, docs/funcionalidades/estilo-respuestas.md).
 * Alejandro: «que esa respuesta se pueda modificar al gusto… y que esta modificación la vaya aprendiendo la IA».
 *
 * 1. Al guardar o mandar un mensaje editado (CRM o app) se registra el par propuesta → final (`registrar`).
 * 2. `leads:aprender-estilo` (cada 30 min) le pide a la IA reglas GENERALES de estilo por persona (`aprender`).
 * 3. `paraPrompt` mete esas reglas + 2 mensajes reales suyos del mismo tipo de caso en cada sugerencia nueva.
 * Las reglas duras del CRM (tú, sin fórmulas de spam, una pregunta al final…) siempre mandan sobre el estilo aprendido.
 */
class EstiloRespuestas
{
    /** Líneas de estilo que se guardan por persona (las más recientes): el prompt no debe crecer sin fin. */
    public const MAX_LINEAS = 25;

    public function __construct(private readonly AIManager $ai) {}

    public static function normalizar(?string $t): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $t));
    }

    /** Guarda la corrección si el texto cambió. Una por lead y toque mientras no se haya aprendido (re-guardar la actualiza). */
    public static function registrar(FormSubmission $lead, ?User $user, int $toque, ?string $original, ?string $final): bool
    {
        $a = self::normalizar($original);
        $b = self::normalizar($final);
        if ($a === '' || $b === '' || $a === $b || ! Schema::hasTable('respuestas_corregidas')) {
            return false;
        }
        $clave = ['form_submission_id' => $lead->id, 'toque' => max(0, min(255, $toque)), 'aprendida_at' => null];
        $datos = ['user_id' => $user?->id, 'caso' => rescue(fn () => ProtocoloLeads::caso($lead), null, false),
            'original' => mb_substr((string) $original, 0, 3000), 'final' => mb_substr((string) $final, 0, 3000), 'updated_at' => now()];
        $existe = DB::table('respuestas_corregidas')->where($clave)->value('id');
        $existe ? DB::table('respuestas_corregidas')->where('id', $existe)->update($datos)
            : DB::table('respuestas_corregidas')->insert($clave + $datos + ['created_at' => now()]);

        return true;
    }

    /** Bloque para el prompt de la respuesta sugerida. Vacío si la persona aún no tiene estilo ni mensajes corregidos. */
    public static function paraPrompt(?User $user, ?string $caso = null): string
    {
        if (! $user || ! Schema::hasTable('respuestas_corregidas')) {
            return '';
        }
        $reglas = trim((string) DB::table('users')->where('id', $user->id)->value('estilo_respuestas'));
        $ejemplos = DB::table('respuestas_corregidas')->where('user_id', $user->id)
            ->when($caso, fn ($q) => $q->where('caso', $caso))->latest('updated_at')->limit(2)->pluck('final');
        if ($reglas === '' && $ejemplos->isEmpty()) {
            return '';
        }
        $nombre = trim((string) ($user->full_name ?: $user->name));
        $txt = "ESTILO DE {$nombre} (aprendido de cómo corrige los mensajes antes de mandarlos; síguelo, pero las Reglas de abajo mandan si chocan):";
        if ($reglas !== '') {
            $txt .= "\n{$reglas}";
        }
        if ($ejemplos->isNotEmpty()) {
            $txt .= "\nAsí quedaron mensajes reales suyos para este tipo de caso (imita el tono, el largo y la forma; NUNCA copies sus datos, nombres ni fechas):\n"
                . $ejemplos->map(fn ($e) => '«' . mb_substr(self::normalizar($e), 0, 600) . '»')->implode("\n");
        }

        return $txt;
    }

    /** Aprende de las correcciones pendientes de una persona. @return list<string> reglas nuevas */
    public function aprender(User $user): array
    {
        $pares = DB::table('respuestas_corregidas')->where('user_id', $user->id)->whereNull('aprendida_at')->orderBy('id')->limit(10)->get();
        if ($pares->isEmpty()) {
            return [];
        }
        $existentes = trim((string) DB::table('users')->where('id', $user->id)->value('estilo_respuestas')) ?: '(ninguna)';
        $lista = $pares->map(fn ($p, $i) => ($i + 1) . ". CASO: {$p->caso} · TOQUE {$p->toque}\n   PROPUESTA: «" . self::normalizar($p->original) . "»\n   LO QUE MANDÓ: «" . self::normalizar($p->final) . '»')->implode("\n\n");
        $nombre = trim((string) ($user->full_name ?: $user->name));
        $prompt = <<<PROMPT
Eres el jefe comercial de Home del Valle (inmobiliaria en Benito Juárez, CDMX). {$nombre} corrigió mensajes de WhatsApp
que el CRM le propuso para leads antes de mandarlos. Abajo están la propuesta y lo que de verdad mandó.

Tu tarea: deducir QUÉ PREFERENCIAS DE ESTILO GENERALES tiene {$nombre} (tono, largo, saludo, cómo pregunta, qué quita,
qué agrega siempre, palabras que evita o que usa), para que las próximas propuestas ya salgan a su gusto.

Reglas para tu respuesta:
- Máximo 3 reglas nuevas. Cada una en una frase corta, imperativa, de máximo 180 caracteres, en español.
- Solo preferencias que sirvan para OTROS leads: nada de un nombre, una colonia, un inmueble, una fecha o un dato de un caso.
- Si una corrección solo arregló un dato de ese lead (nombre, horario, precio), no saques regla de ella.
- No repitas ni reformules las que ya existen. Si no hay nada nuevo, devuelve una lista vacía.
- No inventes: la preferencia debe notarse claramente en las correcciones.

PREFERENCIAS QUE YA EXISTEN:
{$existentes}

CORRECCIONES:
{$lista}

Devuelve SOLO JSON: {"reglas": ["...", "..."]}
PROMPT;

        try {
            $raw = $this->ai->agent('leads.estilo', $prompt);
        } catch (\Throwable $e) {
            Log::warning('EstiloRespuestas: falló la IA', ['user_id' => $user->id, 'error' => $e->getMessage()]);

            return [];   // se reintenta en la siguiente corrida
        }
        $nuevas = self::parsear($raw);
        $actuales = mb_strtolower($existentes);
        $agregadas = array_values(array_filter($nuevas, fn ($l) => mb_strlen($l) >= 12 && ! str_contains($actuales, mb_strtolower(mb_substr($l, 0, 40)))));
        if ($agregadas) {
            $lineas = array_values(array_filter(preg_split('/\R/', $existentes === '(ninguna)' ? '' : $existentes), fn ($x) => trim($x) !== ''));
            foreach ($agregadas as $l) {
                $lineas[] = '- ' . $l;
            }
            DB::table('users')->where('id', $user->id)->update(['estilo_respuestas' => implode("\n", array_slice($lineas, -self::MAX_LINEAS))]);
        }
        DB::table('respuestas_corregidas')->whereIn('id', $pares->pluck('id'))->update(['aprendida_at' => now()]);

        return $agregadas;
    }

    /** @return list<string> */
    public static function parsear(string $raw): array
    {
        if (preg_match('/\{.*\}/s', $raw, $m)) {
            $j = json_decode($m[0], true);
            if (is_array($j['reglas'] ?? null)) {
                return array_values(array_filter(array_map(fn ($x) => trim((string) $x), $j['reglas'])));
            }
        }

        return [];
    }
}
