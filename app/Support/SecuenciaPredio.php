<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Models\User;
use Illuminate\Support\Facades\URL;

/**
 * Secuencias de seguimiento de «Analiza tu predio» y «Vende a desarrolladora» (2026-12-21,
 * docs/funcionalidades/secuencias-predio.md). Alejandro: «hay que tener muy bien definidas las secuencias de seguimiento»;
 * el primer paso es una LLAMADA, y se le ofrece llamada, videollamada o cita, lo que prefiera (puede vivir en otro estado).
 *
 * Una por lo que dijo en el formulario (antes: los mismos 4 toques de 0/3/7/14 para todos):
 *  - pronto  (vende en 6 meses):   días 0 · 1 · 3 · 7 · 14
 *  - despues (6 a 12 meses o más): días 0 · 4 · 10 · 21
 *  - saber   (solo quiere saber):  días 0 · 7 · 21
 *  - curioso (curiosidad / asesor): días 0 · 7
 * Cada toque lleva un dato de SU predio o material útil (resumen, cómo compran las constructoras, panorama de valor) y una
 * sola pregunta. Nunca pesos en el mensaje. La herencia no se toca (es contexto; lead 386). Predio chico y carta: su camino propio.
 */
class SecuenciaPredio
{
    public const SECUENCIAS = [
        'pronto' => ['nombre' => 'Vende pronto (6 meses)', 'dias' => [0, 1, 3, 7, 14], 'despues' => 'Si no contestó: nutrición y recordatorio a 2 meses.'],
        'despues' => ['nombre' => 'Más adelante (6 a 12 meses)', 'dias' => [0, 4, 10, 21], 'despues' => 'Si no contestó: nutrición y recordatorio a 3 meses («¿cómo van con la idea de vender?»).'],
        'saber' => ['nombre' => 'Solo quiere saber', 'dias' => [0, 7, 21], 'despues' => 'Si no contestó: nutrición y recordatorio a 6 meses.'],
        'curioso' => ['nombre' => 'Curiosidad o asesor', 'dias' => [0, 7], 'despues' => 'Cerrar (a un asesor se le ofrece colaborar).'],
    ];

    public static function aplica(FormSubmission $l): bool
    {
        return in_array(ProtocoloLeads::caso($l), ['predio_analiza', 'predio_vende'], true);
    }

    public static function segmento(FormSubmission $l): string
    {
        $p = $l->payload ?? [];
        $rel = mb_strtolower((string) ($p['relacion'] ?? ''));
        $int = mb_strtolower((string) ($p['intencion'] ?? ''));

        return match (true) {
            str_contains($rel, 'curiosidad') || str_contains($rel, 'asesor') => 'curioso',
            str_contains($int, 'próximos 6 meses') || str_contains(mb_strtolower((string) ($p['le_interesa'] ?? '')), 'vender') || str_contains(mb_strtolower((string) ($p['le_interesa'] ?? '')), 'ofrecieron') => 'pronto',
            str_contains($int, 'solo quiero saber') || str_contains(mb_strtolower((string) ($p['le_interesa'] ?? '')), 'cuánto vale') => 'saber',
            default => 'despues',
        };
    }

    public static function total(FormSubmission $l): int
    {
        return count(self::SECUENCIAS[self::segmento($l)]['dias']);
    }

    /** Días al siguiente toque después del intento N sin respuesta (null = se acabó la secuencia: decidir). */
    public static function plazo(FormSubmission $l, int $intentos): ?int
    {
        $d = self::SECUENCIAS[self::segmento($l)]['dias'];

        return isset($d[$intentos]) ? max(1, $d[$intentos] - $d[$intentos - 1]) : null;
    }

    public static function etiqueta(FormSubmission $l, int $toque): string
    {
        $s = self::SECUENCIAS[self::segmento($l)];
        $dia = $s['dias'][$toque - 1] ?? null;

        return $s['nombre'] . ' · toque ' . $toque . ' de ' . count($s['dias']) . ($dia !== null ? ' (día ' . $dia . ')' : '')
            . ($toque === count($s['dias']) ? ' · cierre' : '');
    }

    /** Un dato concreto de SU predio, sin pesos: «tu terreno de 668 m² permite hasta 7 departamentos». */
    public static function dato(FormSubmission $l): string
    {
        $p = $l->payload ?? [];
        $conPotencial = str_contains((string) ($p['potencial'] ?? ''), 'alto') || str_contains((string) ($p['potencial'] ?? ''), 'medio');

        return match (true) {
            ! empty($p['terreno_m2']) && ! empty($p['viviendas_permitidas']) && $conPotencial => "tu terreno de {$p['terreno_m2']} m² permite hasta {$p['viviendas_permitidas']} departamentos",
            ! empty($p['terreno_m2']) && ! empty($p['zonificacion']) => "tu terreno de {$p['terreno_m2']} m² tiene zonificación {$p['zonificacion']}",
            ! empty($p['zonificacion']) => "tu predio tiene zonificación {$p['zonificacion']}",
            default => 'lo revisamos con los datos oficiales de zonificación',
        };
    }

    public static function urlResumen(FormSubmission $l): string
    {
        // Firmada con el dominio público aunque se arme desde el CRM (admin.): la ruta valida la firma con el host completo
        URL::forceRootUrl(rtrim((string) config('app.url'), '/'));
        try {
            return LigasCortas::para(URL::signedRoute('landing.analiza-predio.reporte', ['submission' => $l->id]));
        } finally {
            URL::forceRootUrl(null);
        }
    }

    private const FORMAS = 'por llamada, videollamada o en persona, como te acomode';

    /** El mensaje del toque (1..total). */
    public static function mensaje(FormSubmission $l, int $toque, string $hola, string $quien, ?User $asesor = null): string
    {
        $seg = self::segmento($l);
        $p = $l->payload ?? [];
        $col = ! empty($p['predio_colonia']) ? ' en ' . \Illuminate\Support\Str::title(mb_strtolower($p['predio_colonia'])) : '';
        $dato = self::dato($l);
        $ultimo = $toque >= self::total($l);
        $compran = 'Las constructoras compran de dos formas: de contado al firmar la escritura, o con departamentos nuevos en el mismo lugar (permuta).';

        if ($ultimo) {
            return $seg === 'curioso'
                ? "{$hola} {$quien} Te dejo mis datos por si más adelante te sirve revisar un predio. Aquí estoy."
                : "{$hola} {$quien} Para no llenarte de mensajes, dejo la revisión de tu predio en pausa. Cuando quieras retomarlo, escríbeme y lo vemos " . self::FORMAS . '.';
        }
        if ($toque === 1) {
            // «Que se vea que estamos trabajando en el análisis de su predio… que no se sienta forzado a una llamada; buscar
            // confianza desde el principio» (Alejandro, 2026-12-21, su mensaje real a Juan). Avance + UNA pregunta fácil.
            if ($seg === 'curioso') {
                return "{$hola} {$quien} Me llegó el análisis de tu predio{$col}: {$dato}. Si te surge alguna duda sobre lo que viste, con gusto te la resuelvo.";
            }

            return "{$hola} {$quien} Estoy revisando el análisis de tu predio{$col} que hiciste en nuestro sitio: {$dato}. "
                . 'Hay algunos aspectos del terreno que me gustaría complementar para prepararte una opinión de valor más precisa. '
                . self::preguntaFacil($l);
        }

        return match ($seg) {
            'pronto' => match ($toque) {
                2 => "{$hola} {$quien} Sigo con la revisión de tu predio{$col}. Para cerrarla me falta ver el frente y las colindancias, que es lo que más pesa en el valor de un terreno. ¿Te acomoda verlo en una llamada corta, por videollamada o en persona?",
                3 => "{$hola} {$quien} Te comparto el avance: el resumen de tu predio está aquí " . self::urlResumen($l) . "\n\n{$compran} Cuando lo platiquemos te digo cuál conviene en tu caso.",
                default => "{$hola} {$quien} Ya casi tengo lista la opinión de valor de tu predio; solo me falta revisar el frente y las colindancias, " . self::FORMAS . '. ¿Lo vemos esta semana?',
            },
            'despues' => match ($toque) {
                2 => "{$hola} {$quien} Te comparto el avance del análisis de tu predio, para que lo tengas a la mano: " . self::urlResumen($l) . "\n\n{$compran} Sin prisa: cuando quieras lo platicamos " . self::FORMAS . '.',
                // Predio para constructora: el valor está en el terreno; un panorama COMO CASA lo ancla mal (2026-12-21, lead 386)
                default => self::valorEnTerreno($l)
                    ? "{$hola} {$quien} Sigo con el análisis de tu predio{$col}: {$dato}, así que su valor está sobre todo en el terreno. Para calcular cuánto vale como terreno me falta el frente y unas fotos de la fachada. ¿Me los compartes cuando puedas?"
                    : (PanoramaValor::datos($l)
                    ? "{$hola} {$quien} Con los datos de catastro te preparé un primer panorama de valor de tu casa: " . PanoramaValor::url($l) . "\n\nEs un rango amplio; con los metros reales y unas fotos lo afino. ¿Te interesa?"
                    : "{$hola} {$quien} Para afinar el análisis de tu predio me ayudarían los metros de construcción y unas fotos de la casa. ¿Me los compartes cuando puedas?"),
            },
            default => "{$hola} {$quien} Te comparto el avance del análisis de tu predio: " . self::urlResumen($l) . "\n\n{$compran} Si te surge alguna duda, la vemos " . self::FORMAS . '.',
        };
    }

    /** Predio para constructora (AnalisisPredio::paraConstructora) o con 1.5 veces o más por construir: vale por el terreno. */
    public static function valorEnTerreno(FormSubmission $l): bool
    {
        $p = $l->payload ?? [];
        $veces = (float) str_replace(',', '', (string) ($p['veces_lo_construido'] ?? 0));

        $pc = AnalisisPredio::paraConstructora($p);

        return $pc === true || ($pc === null && $veces >= 1.5);   // predio chico: vale más como casa
    }

    /** Una pregunta que se contesta en un renglón y sirve para la opinión de valor (y demuestra que ya revisamos su caso). */
    public static function preguntaFacil(FormSubmission $l): string
    {
        $p = $l->payload ?? [];
        $m2 = $p['construccion_actual_m2'] ?? null;
        $anio = $p['anio_construccion'] ?? null;

        return $m2 && $anio
            ? "Catastro registra {$m2} m² construidos, de {$anio}: ¿la casa sigue así o tiene alguna ampliación?"
            : 'Cuando puedas, ¿me cuentas cuántos niveles tiene la casa y si tiene alguna ampliación?';
    }
}
