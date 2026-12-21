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
            default => 'lo revisamos con los datos oficiales de SEDUVI',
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
            return "{$hola} {$quien} Me llegó el análisis de tu predio{$col}: {$dato}. "
                . ($seg === 'pronto'
                    ? 'Me gustaría platicarte qué significa y cuánto podría valer como terreno. ¿Te queda mejor una llamada, una videollamada o que nos veamos?'
                    : ($seg === 'curioso' ? 'Si te surge alguna duda sobre lo que viste, con gusto te la resuelvo.'
                    : ($seg === 'saber' ? 'Si quieres, te explico qué significa, sin compromiso. ¿Qué te gustaría saber de tu predio?'
                    : 'Si quieres, te explico qué significa y qué opciones tienes, sin compromiso. ¿Prefieres una llamada, una videollamada o que nos veamos?')));
        }

        return match ($seg) {
            'pronto' => match ($toque) {
                2 => "{$hola} {$quien} Te busqué ayer por tu predio{$col}. ¿Te marco hoy en la tarde, o prefieres que lo veamos por videollamada?",
                3 => "{$hola} {$quien} Te dejo el resumen de tu predio: " . self::urlResumen($l) . "\n\n{$compran} En 10 minutos te digo cuál conviene en tu caso. ¿Cuándo te acomoda?",
                default => "{$hola} {$quien} Lo que más pesa en el precio de un terreno como el tuyo es el frente y las colindancias, y eso se revisa en una visita corta o por videollamada con unas fotos. ¿Lo vemos esta semana?",
            },
            'despues' => match ($toque) {
                2 => "{$hola} {$quien} Sin prisa: te dejo el resumen de tu predio para que lo tengas a la mano: " . self::urlResumen($l) . "\n\n{$compran} Cuando lo quieras platicar, lo vemos " . self::FORMAS . '.',
                default => PanoramaValor::datos($l)
                    ? "{$hola} {$quien} Te preparé un panorama de valor de tu casa con los datos de catastro: " . PanoramaValor::url($l) . "\n\nEs un rango amplio; si me compartes los metros reales y unas fotos, lo afinamos. ¿Te interesa?"
                    : "{$hola} {$quien} Si me compartes los metros de construcción y unas fotos de tu casa, te preparo sin costo un panorama de lo que podría valer como terreno. ¿Te interesa?",
            },
            default => "{$hola} {$quien} Te dejo el resumen de tu predio: " . self::urlResumen($l) . "\n\n{$compran} Si te surge alguna duda, la vemos " . self::FORMAS . '.',
        };
    }
}
