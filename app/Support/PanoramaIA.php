<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Models\User;
use App\Services\AI\AIManager;
use Illuminate\Support\Str;

/**
 * ✨ Redactar con IA «Lo que nos contaste» y «Nuestra lectura de tu caso» del Panorama (2026-12-22, lead 381). Alejandro: «que
 * la parte de lo que nos contaste se autogenere y con eso nosotros solo adecuar el texto, y en nuestra lectura de tu caso
 * también». Lee las respuestas de la llamada, el inmueble, las notas de todos y lo acordado; solo propone texto para el
 * cuadro (se guarda como cualquier edición). Los pasos legales siguen siendo los textos fijos que valida Ana Laura.
 * Agente `legal.panorama` (Sonnet 5.5, Configuración → IA).
 */
class PanoramaIA
{
    public const AGENTE = 'legal.panorama';

    public const CAMPOS = ['resumen', 'analisis'];

    public static function redactar(FormSubmission $l, string $campo, User $yo): ?string
    {
        if (! in_array($campo, self::CAMPOS, true) || ! PanoramaLegal::tipo($l)) {
            return null;
        }
        $prompt = self::contexto($l) . "\n\n" . self::instrucciones($campo);
        $raw = rescue(fn () => app(AIManager::class)->agent(self::AGENTE, $prompt, null, ['_service' => self::AGENTE, 'max_tokens' => 3000]), null, true);
        $txt = self::limpiar((string) $raw);
        if ($txt !== '' && ($p = EstiloMensajes::prohibida($txt))) {
            $raw2 = rescue(fn () => app(AIManager::class)->agent(self::AGENTE, $prompt . "\n\nCORRIGE: usaste «{$p}», que está prohibido. Reescribe sin esa frase.", null, ['_service' => self::AGENTE, 'max_tokens' => 3000]), null, true);
            $txt = self::limpiar((string) $raw2) ?: $txt;
        }

        return $txt !== '' ? Str::limit($txt, $campo === 'resumen' ? 3000 : 5000, '') : null;
    }

    private static function limpiar(string $t): string
    {
        $t = trim(preg_replace('/^```\w*|```$/m', '', trim($t)));

        return trim($t, " \n\"«»");
    }

    /** Lo que sabemos del caso, en texto para la IA. */
    public static function contexto(FormSubmission $l): string
    {
        $tipo = PanoramaLegal::tipo($l);
        $d = PanoramaLegal::datos($l);
        $g = PanoramaLegal::guardado($l);
        $camino = PanoramaLegal::camino($d);
        $t = 'CASO: ' . PanoramaLegal::TIPOS[$tipo] . ($tipo !== 'juicio' && $tipo !== 'regularizacion' ? ' · camino: ' . ['notario' => 'ante notario', 'juicio' => 'en juicio', 'por_confirmar' => 'por confirmar'][$camino['clave']] . ' (' . $camino['porque'] . ')' : '') . "\n";
        $t .= 'Cliente: ' . (LeadSituacion::nombreReal($l) ?: 'sin nombre') . "\n";
        if ($donde = InmuebleLead::linea($l, false) ?: trim((string) $l->inmueble_ciudad)) {
            $t .= "Inmueble: {$donde}" . (($ti = InmuebleLead::get($l)['tipo'] ?? null) ? ' (' . (InmuebleLead::TIPOS[$ti] ?? $ti) . ')' : '') . "\n";
        }
        $t .= "\nRESPUESTAS DE LA LLAMADA:\n";
        $defs = PanoramaLegal::PREGUNTAS + RutaHerencia::DATOS;
        foreach ($d as $k => $v) {
            if (isset($defs[$k]['opciones'][$v])) {
                $t .= '- ' . $defs[$k]['dato'] . ' ' . $defs[$k]['opciones'][$v] . "\n";
            } elseif (isset(PanoramaLegal::FECHAS[$k])) {
                $t .= '- ' . PanoramaLegal::FECHAS[$k] . ": {$v}\n";
            }
        }
        $notas = PanoramaLegal::notas($l);
        if ($notas) {
            $nombres = User::whereIn('id', array_keys($notas))->pluck('name', 'id');
            $t .= "\nNOTAS DEL EQUIPO EN LA LLAMADA (lo más importante: aquí está lo que contó; manda sobre las respuestas de arriba si se contradicen):\n";
            foreach ($notas as $id => $n) {
                $t .= '--- ' . ($nombres[$id] ?? 'Notas') . ":\n" . Str::limit(trim($n), 3000) . "\n";
            }
        }
        if (($g['cotizacion_estado'] ?? null) === 'acepto' && ! empty($g['cotizado'])) {
            $t .= "\nACORDADO: nuestros honorarios por la asesoría y el acompañamiento son $" . number_format((float) $g['cotizado']) . ' (ya los aceptó; los muestra el PDF en su propia sección).' . "\n";
        }
        if (! empty($g['resumen'])) {
            $t .= "\n«LO QUE NOS CONTASTE» ACTUAL:\n" . $g['resumen'] . "\n";
        }
        $t .= "\nPASOS QUE YA TRAE EL PDF (textos fijos, no los repitas):\n";
        foreach (PanoramaLegal::pasos($tipo, $camino['clave']) as $p) {
            $t .= '- ' . (is_array($p) ? implode(': ', array_filter(array_map('strval', $p))) : $p) . "\n";
        }

        return $t;
    }

    private static function instrucciones(string $campo): string
    {
        $comun = "REGLAS: de tú, cálido y claro, en palabras sencillas (no jerga legal sin explicarla). Nada de cifras de impuestos, derechos o honorarios de notaría. "
            . "No prometas plazos ni resultados. No inventes datos: usa solo lo que dicen las respuestas y las notas; si algo no se sabe, no lo afirmes. "
            . "No repitas los pasos del PDF. Sin saludo ni firma, sin títulos, sin viñetas, sin emojis. Responde SOLO con el texto.\n" . EstiloMensajes::reglasIA();

        return $campo === 'resumen'
            ? "TAREA: escribe «Lo que nos contaste», el primer bloque del PDF «Panorama de tu caso» que le mandamos al cliente. Es lo que entendimos de su situación, "
                . "para que vea que lo escuchamos: quiénes fallecieron y en qué orden, cuántos son los hermanos o herederos, qué acordaron entre ellos (por ejemplo, si algunos van a renunciar o repudiar su parte), "
                . "a nombre de quién está el inmueble, qué quieren lograr al final. 3 a 5 frases, en segunda persona («nos contaste que…», «tu papá…»). No le digas qué hacer: eso va en la lectura.\n" . $comun
            : "TAREA: escribe «Nuestra lectura de tu caso», el bloque que firma Ana Laura Monsivais (legal y fiscal de Home del Valle) en el PDF. En primera persona del plural («vemos», «te recomendamos»). "
                . "Di qué vemos en su caso y por qué le toca ese camino, los puntos de cuidado propios de SU caso (por ejemplo: en doble sucesión se resuelven las dos herencias en orden; el repudio lo hace cada heredero ante notario, es definitivo y conviene que lo hagan todos los que renuncian en la misma firma; "
                . "si estaban casados por bienes mancomunados la mitad era del cónyuge), y qué haríamos primero con él en enero. 1 o 2 párrafos cortos, máximo 120 palabras. "
                . "Solo afirma lo legal que es general y seguro; si algo depende del notario, dilo así.\n" . $comun;
    }
}
