<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Fechas importantes para el plan del mes de redes (2026-12-10, docs/funcionalidades/redes-plan-mensual.md).
 * Alejandro: «incluir fechas importantes o días festivos, considerarlos». Si un día del plan cae en una de estas
 * fechas, ese día sale un post de la fecha (formato ed-fecha) en lugar del de la semana.
 *
 * Tono: «celebra» (cálido, sin vender), «util» (un recordatorio práctico para el dueño, con cierre) y «solemne»
 * (respeto, sin vender, sin cierre comercial). Fuera a propósito: fechas religiosas (12 de diciembre) y fechas que
 * cambian cada año sin regla fija (Jornada Notarial, Buen Fin): esas se agregan a mano en el calendario.
 * Cifras: ninguna (ni porcentajes del predial): la IA no las pone y aquí tampoco.
 */
class FechasRedes
{
    /** @return array<string, array{nombre:string, tono:string, idea:string, hora?:int, url?:string}> */
    public const FECHAS = [
        'anio_nuevo' => ['nombre' => 'Año Nuevo', 'tono' => 'celebra', 'hora' => 11,
            'idea' => 'Arrancar el año en casa: un deseo sencillo para el año y la idea de que un hogar es donde empiezan los planes. Sin vender.'],
        'reyes' => ['nombre' => 'Día de Reyes', 'tono' => 'celebra',
            'idea' => 'La rosca en la mesa de casa, la familia reunida; quien saca el muñeco invita los tamales. Cálido, sin vender.'],
        'predial' => ['nombre' => 'Predial con descuento', 'tono' => 'util',
            'idea' => 'Recordatorio: en enero y febrero el predial de la CDMX tiene descuento por pago anticipado; también si el inmueble se heredó y la boleta sigue a nombre de quien falleció, se puede y conviene pagar. SIN porcentajes.'],
        'san_valentin' => ['nombre' => 'Día del Amor y la Amistad', 'tono' => 'celebra',
            'idea' => 'Comprar o rentar con tu pareja: el primer hogar juntos; una idea útil breve (que el contrato o la escritura vaya a nombre de los dos si así lo quieren). Ligero.'],
        'benito_juarez' => ['nombre' => 'Natalicio de Benito Juárez', 'tono' => 'celebra',
            'idea' => 'Nuestra alcaldía lleva su nombre: orgullo de barrio por Benito Juárez (Del Valle, Narvarte, Nápoles, Portales…), sus parques y su vida de colonia. Sin vender.'],
        'semana_santa' => ['nombre' => 'Semana Santa', 'tono' => 'util',
            'idea' => 'Si sales de vacaciones y tu casa o departamento se queda solo: 3 cuidados sencillos (llaves con alguien de confianza, cerrar el gas, avisar al administrador o vigilancia). Cierre suave.'],
        'declaracion' => ['nombre' => 'Declaración anual', 'tono' => 'util',
            'idea' => 'Abril es mes de la declaración anual de personas físicas: si vendiste o rentaste un inmueble el año pasado, revísalo con tu contador. SIN montos ni tasas.'],
        'nino' => ['nombre' => 'Día del Niño', 'tono' => 'celebra',
            'idea' => 'La casa donde uno crece: el pasillo para correr, el parque de la esquina en la colonia. Nostálgico y cálido, sin vender.'],
        'madres' => ['nombre' => 'Día de las Madres', 'tono' => 'celebra', 'hora' => 9,
            'idea' => 'La casa de mamá: el lugar al que siempre se vuelve. Felicitación sobria y cálida, sin vender.'],
        'padre' => ['nombre' => 'Día del Padre', 'tono' => 'celebra', 'hora' => 10,
            'idea' => 'Papá y la casa: el que arreglaba todo, el que cuidó el patrimonio. Felicitación sobria, sin vender.'],
        'independencia' => ['nombre' => 'Día de la Independencia', 'tono' => 'celebra',
            'idea' => 'Viva México: la noche del 15 en la colonia, en casa con los de siempre. Breve y orgulloso, sin vender.'],
        'sismo' => ['nombre' => '19 de septiembre', 'tono' => 'solemne', 'hora' => 10,
            'idea' => 'Memoria de los sismos de 1985 y 2017 y día del simulacro: invitar a tener un plan familiar, ubicar la salida y la zona de menor riesgo, y si tu inmueble tiene daños visibles, pedir revisión de un especialista. Con respeto, SIN vender ni CTA comercial.'],
        'arquitecto' => ['nombre' => 'Día del Arquitecto', 'tono' => 'celebra',
            'idea' => 'Homenaje a la arquitectura de nuestras colonias: casas funcionalistas y art déco de Del Valle y Narvarte, edificios que cuentan la historia del barrio. Tono de revista de arquitectura, sin vender.'],
        'muertos' => ['nombre' => 'Día de Muertos', 'tono' => 'celebra',
            'idea' => 'La ofrenda en casa: honrar a los nuestros en el lugar donde vivieron. Respetuoso y cálido; NO hables de herencias ni de vender.'],
        'posadas' => ['nombre' => 'Posadas', 'tono' => 'celebra', 'hora' => 19,
            'idea' => 'Empiezan las posadas: la piñata en el patio o en la calle cerrada, los vecinos del edificio, el ponche en la cocina. Vida de colonia, cálido, sin vender.'],
        'nochebuena' => ['nombre' => 'Nochebuena', 'tono' => 'celebra', 'hora' => 12,
            'idea' => 'La cena en casa, la mesa larga. Felicitación cálida del equipo, sin vender.'],
        'fin_de_anio' => ['nombre' => 'Fin de año', 'tono' => 'celebra', 'hora' => 12,
            'idea' => 'Gracias a quienes nos confiaron su casa este año; deseo para el que viene. Breve y sincero, sin cifras ni presumir.'],
    ];

    /** Qué fecha cae ese día (o null). */
    public static function paraDia(Carbon $d): ?array
    {
        $clave = self::claveDe($d);

        return $clave ? ['clave' => $clave, 'fecha' => $d->copy()->locale('es')->isoFormat('D [de] MMMM')] + self::FECHAS[$clave] : null;
    }

    public static function claveDe(Carbon $d): ?string
    {
        $md = $d->format('m-d');
        $fijas = ['01-01' => 'anio_nuevo', '01-06' => 'reyes', '02-14' => 'san_valentin', '03-21' => 'benito_juarez', '04-15' => 'declaracion',
            '04-30' => 'nino', '05-10' => 'madres', '09-15' => 'independencia', '09-19' => 'sismo', '10-01' => 'arquitecto', '11-02' => 'muertos', '12-16' => 'posadas',
            '12-24' => 'nochebuena', '12-31' => 'fin_de_anio'];
        if (isset($fijas[$md])) {
            return $fijas[$md];
        }
        // Predial: el primer lunes hábil después de Reyes (la gente ya regresó)
        if ($d->month === 1 && $d->isMonday() && $d->day > 6 && $d->day <= 13) {
            return 'predial';
        }
        // Día del Padre: tercer domingo de junio
        if ($d->month === 6 && $d->isSunday() && (int) ceil($d->day / 7) === 3) {
            return 'padre';
        }
        // Semana Santa: el lunes de esa semana (antes de que la gente salga), 6 días antes del domingo de Pascua
        if (in_array($d->month, [3, 4], true)) {
            $pascua = self::pascua($d->year);
            if ($d->isSameDay($pascua->copy()->subDays(6))) {
                return 'semana_santa';
            }
        }

        return null;
    }

    /** Domingo de Pascua (algoritmo gregoriano anónimo; sin depender de la extensión calendar del servidor). */
    public static function pascua(int $y): Carbon
    {
        $a = $y % 19; $b = intdiv($y, 100); $c = $y % 100; $d = intdiv($b, 4); $e = $b % 4; $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3); $h = (19 * $a + $b - $d - $g + 15) % 30; $i = intdiv($c, 4); $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7; $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $mes = intdiv($h + $l - 7 * $m + 114, 31); $dia = (($h + $l - 7 * $m + 114) % 31) + 1;

        return Carbon::create($y, $mes, $dia)->startOfDay();
    }
}
