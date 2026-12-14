<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Models\User;

/**
 * Ruta de conversación con los leads de herencia del blog (2026-12-13, docs/funcionalidades/herencias-seguimiento.md).
 * Alejandro: «esta es la secuencia que debemos tomar… mensajes que no se sientan invasivos ni con urgencia de obtener
 * datos y vender».
 *
 *   1. Qué quieren hacer con la propiedad (conservar, ponerla a nombre de los herederos/solo resolver, vender)
 *   2. Situación familiar y de papeles (de acuerdo, mayores de edad, quién tiene la escritura, albacea) — UNA a la vez
 *   3. Orientación: su camino en una frase + la guía de su caso + notario si hace falta
 *   4. Oportunidad inmobiliaria: SOLO si quieren vender o aún no saben → opinión de valor sin costo
 *   5. Reunión con todos los que deciden, opinión de valor y Acuerdo de Representación
 * Conservar / solo resolver: la ruta termina en la orientación y se acompaña (nunca se les ofrece vender).
 *
 * Todo vive en `payload`: `intencion_inmueble` (la misma clave de la calculadora) y `ruta_herencia`
 * (datos del paso 2 + fechas de orientación, opinión ofrecida y reunión). Cada mensaje: presentarse solo si no ha
 * contestado, una idea útil y UNA pregunta, con el porqué de la pregunta (que no se sienta interrogatorio).
 */
class RutaHerencia
{
    public const PASOS = [
        1 => ['titulo' => 'Qué quieren hacer con la propiedad', 'objetivo' => 'Saber si la quieren conservar, solo resolver la sucesión o vender. Una sola pregunta, con tres caminos.'],
        2 => ['titulo' => 'Su situación familiar y de papeles', 'objetivo' => 'Entender si pueden ir ante notario: si están de acuerdo, si todos son mayores de edad, quién tiene la escritura y si hay albacea. Una pregunta por mensaje.'],
        3 => ['titulo' => 'Orientación', 'objetivo' => 'Explicarle su camino en una frase, mandarle la guía de su caso y, si les sirve, conectarlos con el notario.'],
        4 => ['titulo' => 'Oportunidad inmobiliaria', 'objetivo' => 'Solo si quieren vender o aún no deciden: ofrecer la opinión de valor sin costo (cuánto vale hoy y cuánto le quedaría a cada heredero).'],
        5 => ['titulo' => 'Reunión y Acuerdo', 'objetivo' => 'Conocer el inmueble con TODOS los que deciden, entregar la opinión de valor y proponer el Acuerdo de Representación.'],
    ];

    /** Lo que piensan hacer. «resolver» = ponerla a nombre de los herederos sin decidir más. */
    public const INTENCIONES = [
        'vender' => 'Venderla',
        'conservar' => 'Conservarla',
        'resolver' => 'Solo resolver la sucesión (ponerla a su nombre)',
        'no_sabemos' => 'Aún no saben',
    ];

    /** Paso 2, en el orden en que se preguntan (lo que más cambia el camino primero). */
    public const DATOS = [
        'de_acuerdo' => ['dato' => '¿Están de acuerdo entre herederos?', 'opciones' => ['si' => 'Sí, de acuerdo', 'no' => 'Hay diferencias', 'no_han_hablado' => 'No lo han platicado']],
        'mayores' => ['dato' => '¿Todos son mayores de edad?', 'opciones' => ['si' => 'Sí, todos', 'no' => 'Hay menores']],
        'escritura' => ['dato' => '¿Quién tiene la escritura?', 'opciones' => ['familia' => 'La tiene la familia', 'otro' => 'La tiene alguien más', 'no_hay' => 'No hay o no aparece']],
        'albacea' => ['dato' => '¿Hay albacea?', 'opciones' => ['si' => 'Sí', 'no' => 'Todavía no', 'no_se' => 'No saben']],
    ];

    /** Las marcas de avance que pone el asesor. */
    public const MARCAS = [
        'orientado' => 'Ya lo orienté (camino, guía o notario)',
        'opinion' => 'Aceptó la opinión de valor',
        'reunion' => 'Reunión agendada',
    ];

    public static function aplica(FormSubmission $l): bool
    {
        return LeadSituacion::tema($l) === 'sucesion';
    }

    public static function intencion(FormSubmission $l): ?string
    {
        $i = ($l->payload ?? [])['intencion_inmueble'] ?? null;

        return isset(self::INTENCIONES[$i]) ? $i : null;
    }

    /** Respuestas del paso 2 (lo que se sabe), tomando lo que ya dijo en la calculadora. */
    public static function datos(FormSubmission $l): array
    {
        $p = $l->payload ?? [];
        $d = array_intersect_key((array) ($p['ruta_herencia']['datos'] ?? []), self::DATOS);
        if (! isset($d['escritura']) && ($p['tiene_escrituras'] ?? null) === 'no') {
            $d['escritura'] = 'no_hay';
        }
        if (! isset($d['de_acuerdo']) && (int) ($p['num_herederos'] ?? 0) === 1) {
            $d['de_acuerdo'] = 'si';   // un solo heredero: no hay con quién ponerse de acuerdo
        }

        return $d;
    }

    public static function faltantes(FormSubmission $l): array
    {
        return array_values(array_diff(array_keys(self::DATOS), array_keys(self::datos($l))));
    }

    public static function marca(FormSubmission $l, string $m): ?string
    {
        return ($l->payload ?? [])['ruta_herencia'][$m] ?? null;
    }

    /** ¿Esta familia entra al paso 4? Solo si quieren vender o aún no deciden. */
    public static function hayOportunidad(FormSubmission $l): bool
    {
        return in_array(self::intencion($l), ['vender', 'no_sabemos'], true);
    }

    /** Paso actual (1–5), o 6 = ruta completa / acompañar. */
    public static function paso(FormSubmission $l): int
    {
        return match (true) {
            self::intencion($l) === null => 1,
            self::faltantes($l) !== [] && ! self::marca($l, 'orientado') => 2,
            ! self::marca($l, 'orientado') => 3,
            ! self::hayOportunidad($l) => 6,
            ! self::marca($l, 'opinion') => 4,
            ! self::marca($l, 'reunion') => 5,
            default => 6,
        };
    }

    /** Su camino en una frase (lo que el asesor le explica en el paso 3). Sin cifras: el notario cotiza. */
    public static function camino(FormSubmission $l): string
    {
        $p = $l->payload ?? [];
        $d = self::datos($l);
        $testamento = ($p['con_testamento'] ?? '') === 'si';
        $juicio = ($d['mayores'] ?? null) === 'no' || ($d['de_acuerdo'] ?? null) === 'no';
        $c = match (true) {
            $juicio => 'como hay ' . (($d['mayores'] ?? null) === 'no' ? 'un menor de edad' : 'diferencias entre herederos') . ', la sucesión va ante un juez; es más largo, pero tiene salida',
            $testamento => (($d['de_acuerdo'] ?? null) === 'si' ? 'como hay testamento y están de acuerdo' : 'con testamento y todos de acuerdo') . ', se resuelve ante notario: falta la adjudicación',
            ($d['de_acuerdo'] ?? null) === 'si' && ($d['mayores'] ?? null) === 'si' => 'aunque no hay testamento, como todos son mayores y están de acuerdo, se puede resolver ante notario, sin juicio',
            default => 'sin testamento, si todos son mayores y están de acuerdo, se resuelve ante notario, sin juicio',
        };
        if (($d['escritura'] ?? null) === 'no_hay') {
            $c .= '; en paralelo hay que ubicar los papeles de la casa, que es lo que más tiempo toma';
        } elseif (($d['albacea'] ?? null) !== 'si') {
            $c .= '; el primer paso es nombrar albacea, quien lleva el trámite por la familia';
        }

        return $c;
    }

    /** Mensaje de WhatsApp para el paso en que va (lo usa LeadWhatsAppMessage en el 1.er toque y cuando ya contestó). */
    public static function mensaje(FormSubmission $l, ?User $asesor = null): string
    {
        $nombre = explode(' ', (string) LeadSituacion::nombreReal($l))[0] ?: '';
        $hola = $nombre !== '' ? "Hola {$nombre}" : 'Hola';
        $contesto = (bool) $l->responded_at;
        $firma = $asesor?->name ? 'Soy ' . explode(' ', trim($asesor->name))[0] . ', de Home del Valle' : 'Te escribo de Home del Valle';
        $inicio = $contesto ? "{$hola}." : "{$hola}, ¿qué tal? {$firma}.";
        $vi = $contesto ? '' : ' Vi que usaste nuestra calculadora de sucesión para conocer un estimado de los gastos de tu caso.'
            . (self::intencion($l) === 'vender' ? ' También que piensan venderla: eso se puede ir preparando mientras avanza la sucesión.' : '');
        $colonia = LeadResumen::colonia($l);

        $cuerpo = match (self::paso($l)) {
            1 => "{$vi} Cada familia lo resuelve distinto, así que antes de orientarte te hago una sola pregunta: ¿la idea es conservar la propiedad, ponerla a nombre de los herederos o venderla una vez que esté regularizada?",
            2 => $vi . ' ' . self::preguntaDato($l, self::faltantes($l)[0]),
            3 => ' Con lo que me cuentas, ' . self::camino($l) . '. Te dejo una guía corta de tu caso: «' . GuiasLeads::paraLead($l)['titulo'] . "».\n" . GuiasLeads::url(GuiasLeads::paraLead($l)['slug'], $l)
                . "\n\nSi les sirve, los pongo en contacto con el notario con el que trabajamos para que les cotice. ¿Te lo conecto?",
            4 => self::intencion($l) === 'vender'
                ? ' Como piensan venderla, la venta se puede preparar mientras avanza la sucesión, para no perder meses. Un paso útil es saber cuánto vale hoy: te preparo una opinión de valor sin costo' . ($colonia ? ", con lo que se está vendiendo en {$colonia}" : '') . '. ¿Te interesa?'
                : ' Para decidir entre conservarla o venderla ayuda saber cuánto vale hoy y cuánto le quedaría a cada uno. Si quieren, les preparo una opinión de valor sin costo; no los compromete a nada. ¿Te la preparo?',
            5 => ' Para tu opinión de valor necesito conocer la casa unos 30 minutos, de preferencia con todos los que deciden. ' . (($h = HorariosVisita::frase($asesor)) ? "¿Les queda {$h}?" : '¿Qué día de esta semana les acomoda?'),
            default => ' ¿Cómo van con el trámite de la sucesión? Si les surge alguna duda con el notario o con los papeles, aquí estoy.',
        };

        return trim($inicio . preg_replace('/^ +/', ' ', $cuerpo));
    }

    /** La pregunta del paso 2, con el porqué (para que no se sienta interrogatorio). */
    public static function preguntaDato(FormSubmission $l, string $dato): string
    {
        $testamento = (($l->payload ?? [])['con_testamento'] ?? '') === 'si';

        return match ($dato) {
            'de_acuerdo' => 'Para decirte qué camino les conviene: ¿ya lo platicaron entre los herederos y están de acuerdo? Si lo están, casi siempre se resuelve ante notario, sin juicio.',
            'mayores' => 'Una pregunta más, porque cambia el trámite: ¿todos los herederos son mayores de edad?',
            'escritura' => '¿Saben quién tiene la escritura de la casa? Con una copia basta para empezar, y si no aparece también hay forma.',
            default => $testamento
                ? '¿El testamento nombra albacea, o ya saben quién llevará el trámite?'
                : '¿Ya pensaron quién sería el albacea, es decir, quien lleva el trámite por la familia?',
        };
    }

    /** Para el prompt de la respuesta con IA: en qué paso va y qué toca. */
    public static function textoParaIA(FormSubmission $l): string
    {
        $n = self::paso($l);
        if ($n === 6) {
            return 'RUTA DE HERENCIA: completa' . (self::hayOportunidad($l) ? '' : ' (quieren conservar o solo resolver: NO ofrezcas vender)') . '. Solo acompaña: pregunta cómo van, sin ofrecer nada.';
        }
        $t = "RUTA DE HERENCIA (manda sobre lo demás): va en el paso {$n} de 5, «" . self::PASOS[$n]['titulo'] . '». Objetivo: ' . self::PASOS[$n]['objetivo'];
        if ($n === 2) {
            $t .= ' La pregunta que sigue (solo esta): ' . self::preguntaDato($l, self::faltantes($l)[0]);
        }
        if ($n === 3) {
            $t .= ' Su camino: ' . self::camino($l) . '.';
        }
        if (! self::hayOportunidad($l) && self::intencion($l) !== null) {
            $t .= ' Quieren conservarla o solo resolver: nunca hables de vender ni de opinión de valor.';
        }

        return $t;
    }
}
