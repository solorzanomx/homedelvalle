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
 * Conservar / solo resolver: rama REGULARIZACIÓN (2026-12-13, Alejandro: «venderles el servicio de regularizar sus
 * documentos si no quieren vender»; honorarios $15,000 en casos legales, 2026-12-17): 4) ofrecer que nosotros coordinemos la sucesión y los papeles
 * con el notario (sin precio en el mensaje), 5) propuesta para su caso (HONORARIOS = $15,000, aparte del notario) y contrato. Nunca se
 * les ofrece vender. En las dos ramas: «¿cuándo esperan terminar?» (`fin_estimado`) → `herencias:fin-sucesion` crea la
 * tarea ese día para preguntar qué harán con la casa (habitarla, rentarla o venderla).
 *
 * Todo vive en `payload`: `intencion_inmueble` (la misma clave de la calculadora) y `ruta_herencia`
 * (datos del paso 2 + fechas de orientación, opinión ofrecida y reunión). Cada mensaje: presentarse solo si no ha
 * contestado, una idea útil y UNA pregunta, con el porqué de la pregunta (que no se sienta interrogatorio).
 */
class RutaHerencia
{
    public const PASOS = [
        1 => ['titulo' => 'Qué quieren hacer con la propiedad', 'objetivo' => 'Saber si la quieren conservar, solo resolver la sucesión o vender. Una sola pregunta, con tres caminos.'],
        2 => ['titulo' => 'Su situación familiar y de papeles', 'objetivo' => 'Entender si pueden ir ante notario: si hay testamento, dónde está el inmueble (dirección exacta o cuenta catastral de la boleta predial, para revisarlo en SEDUVI), si están de acuerdo, si todos son mayores de edad, quién tiene la escritura y si hay albacea. Una pregunta por mensaje; lo de la familia (👪) se anota cuando lo cuenta.'],
        3 => ['titulo' => 'Orientación', 'objetivo' => 'Explicarle su camino en una frase, mandarle la guía de su caso y, si les sirve, conectarlos con el notario.'],
        4 => ['titulo' => 'Oportunidad inmobiliaria', 'objetivo' => 'Solo si quieren vender o aún no deciden: ofrecer la opinión de valor sin costo (cuánto vale hoy y cuánto le quedaría a cada heredero).'],
        5 => ['titulo' => 'Reunión y Acuerdo', 'objetivo' => 'Conocer el inmueble con TODOS los que deciden, entregar la opinión de valor y proponer el Acuerdo de Representación.'],
    ];

    /** Pasos 4 y 5 cuando quieren conservar o solo resolver: vender el servicio de regularización (honorarios HONORARIOS). */
    /** Referencia interna (2026-12-20). Desde 2026-12-21 la cotización va ABIERTA por caso (se está midiendo): no se muestra
     *  ni se precarga; lo cotizado queda en el Panorama de su caso (`PanoramaLegal`). */
    public const HONORARIOS = 15000;

    public const PASOS_REGULARIZACION = [
        4 => ['titulo' => 'Ofrecer la regularización', 'objetivo' => 'Ya vieron lo que implica: ofrecer que nosotros coordinemos la sucesión y los papeles con el notario, y prepararles una propuesta para su caso. Sin precio en el mensaje.'],
        5 => ['titulo' => 'Propuesta y contrato', 'objetivo' => 'Propuesta con los honorarios que se coticen para su caso (aparte de los gastos del notario; sin costo si vendemos el inmueble), explicarla en una llamada breve y cerrar el contrato de servicios.'],
    ];

    /** Lo que piensan hacer. «resolver» = ponerla a nombre de los herederos sin decidir más. */
    public const INTENCIONES = [
        'vender' => 'Venderla',
        'conservar' => 'Conservarla',
        'resolver' => 'Solo resolver la sucesión (ponerla a su nombre)',
        'no_sabemos' => 'Aún no saben',
    ];

    /**
     * Paso 2, en el orden en que se preguntan (lo que más cambia el camino primero). `pregunta = false`: se anota cuando
     * sale en la plática, pero no se le pregunta como interrogatorio (2026-12-16, caso real: «mi papá falleció hace 18 años,
     * somos mi mamá, 2 hermanas —una con síndrome de Down—, un hermano y yo»; Alejandro: «no hay en dónde poner esos datos»).
     */
    public const DATOS = [
        'testamento' => ['dato' => '¿Dejó testamento?', 'opciones' => ['si' => 'Sí', 'no' => 'No', 'no_se' => 'No saben']],
        'herederos' => ['dato' => '¿Cuántos herederos son?', 'pregunta' => false, 'opciones' => ['1' => '1', '2' => '2', '3' => '3', '4' => '4', '5' => '5', '6' => '6 o más']],
        'conyuge' => ['dato' => '¿Vive su esposa o esposo?', 'pregunta' => false, 'opciones' => ['si' => 'Sí, es heredera(o)', 'no' => 'No / ya falleció', 'no_casado' => 'No estaba casado(a)']],
        'discapacidad' => ['dato' => '¿Algún heredero con discapacidad?', 'pregunta' => false, 'opciones' => ['si' => 'Sí (puede necesitar apoyo para firmar)', 'no' => 'No']],
        'fallecio' => ['dato' => '¿Hace cuánto falleció?', 'pregunta' => false, 'opciones' => ['menos_1' => 'Menos de 1 año', '1_5' => '1 a 5 años', '5_10' => '5 a 10 años', 'mas_10' => 'Más de 10 años']],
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
        'quiere_propuesta' => 'Quiere la propuesta de regularización',
        'contrato' => 'Contrató la regularización',
        'no_regulariza' => 'No quiere el servicio',
    ];

    /** Qué marcas aplican según la rama. */
    public static function marcasPara(FormSubmission $l): array
    {
        $k = match (true) {
            self::intencion($l) === null => ['orientado'],
            self::hayOportunidad($l) => ['orientado', 'opinion', 'reunion'],
            default => ['orientado', 'quiere_propuesta', 'contrato', 'no_regulariza'],
        };

        return array_intersect_key(self::MARCAS, array_flip($k));
    }

    /** Los 5 pasos con los de la rama que le toca. */
    public static function pasosPara(FormSubmission $l): array
    {
        return self::intencion($l) !== null && ! self::hayOportunidad($l) ? array_replace(self::PASOS, self::PASOS_REGULARIZACION) : self::PASOS;
    }

    public static function rama(FormSubmission $l): ?string
    {
        return self::intencion($l) === null ? null : (self::hayOportunidad($l) ? 'venta' : 'regularizacion');
    }

    /**
     * Solo si el CASO es de herencia (calculadora, artículos de herencias…). Un heredero que llegó por Vende a
     * desarrolladora o Analiza tu predio sigue el procedimiento de predio; la herencia es contexto (2026-12-14).
     */
    public static function aplica(FormSubmission $l): bool
    {
        return LeadSituacion::tema($l) === 'sucesion' && ProtocoloLeads::caso($l) === 'sucesion';
    }

    public static function intencion(FormSubmission $l): ?string
    {
        $p = $l->payload ?? [];
        $i = $p['intencion_inmueble'] ?? null;
        if (isset(self::INTENCIONES[$i])) {
            return $i;
        }
        // Lo que ya dijo en otro formulario (2026-12-14): «quiero vender…», «más adelante», «solo quiero saber»
        $t = mb_strtolower((string) ($p['intencion'] ?? $p['intencion_vender'] ?? ''));

        return match (true) {
            $t === '' => null,
            str_contains($t, 'solo quiero saber') || str_contains($t, 'no sé') || str_contains($t, 'no se') => 'no_sabemos',
            str_contains($t, 'vend') || str_contains($t, 'más adelante') || str_contains($t, 'mas adelante') || str_contains($t, 'pronto') => 'vender',
            default => null,
        };
    }

    /** Respuestas del paso 2 (lo que se sabe), tomando lo que ya dijo en la calculadora. */
    public static function datos(FormSubmission $l): array
    {
        $p = $l->payload ?? [];
        $d = array_intersect_key((array) ($p['ruta_herencia']['datos'] ?? []), self::DATOS);
        if (! isset($d['testamento']) && in_array($p['con_testamento'] ?? null, ['si', 'no'], true)) {
            $d['testamento'] = $p['con_testamento'];   // lo que contestó en la calculadora
        }
        if (! isset($d['herederos']) && (int) ($p['num_herederos'] ?? 0) > 0) {
            $d['herederos'] = (string) min(6, (int) $p['num_herederos']);
        }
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
        $preguntables = array_keys(array_filter(self::DATOS, fn ($def) => $def['pregunta'] ?? true));
        $f = array_values(array_diff($preguntables, array_keys(self::datos($l))));
        // Dónde está el inmueble, justo después del testamento (2026-12-21: «dirección exacta para poder valuar en SEDUVI»)
        if (! InmuebleLead::tieneUbicacion($l)) {
            array_splice($f, in_array('testamento', $f, true) ? 1 : 0, 0, ['ubicacion']);
        }

        return $f;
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
            ! self::hayOportunidad($l) => match (true) {
                (bool) self::marca($l, 'contrato') || (bool) self::marca($l, 'no_regulariza') => 6,
                (bool) self::marca($l, 'quiere_propuesta') => 5,
                default => 4,
            },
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
        $testamento = ($d['testamento'] ?? $p['con_testamento'] ?? '') === 'si';
        $juicio = ($d['mayores'] ?? null) === 'no' || ($d['de_acuerdo'] ?? null) === 'no';
        $c = match (true) {
            ($d['discapacidad'] ?? null) === 'si' && ! $juicio => 'como uno de los herederos tiene una discapacidad, el notario les dirá si basta con nombrarle apoyos ante un juez para que firme o si conviene llevar la sucesión por juicio; en cualquier caso su parte queda protegida',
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
        if (($d['conyuge'] ?? null) === 'si') {
            $c .= '; la parte de la esposa o esposo depende de cómo estaban casados, y eso lo define el notario';
        }
        if (in_array($d['fallecio'] ?? null, ['5_10', 'mas_10'], true)) {
            $c .= '; como han pasado años, conviene revisar si hay predial o agua atrasados';
        }

        return $c;
    }

    /** Mensaje de WhatsApp para el paso en que va (lo usa LeadWhatsAppMessage en el 1.er toque y cuando ya contestó). */
    public static function mensaje(FormSubmission $l, ?User $asesor = null): string
    {
        // Aún no contesta y llegó por el blog: la presentación tranquila (PresentacionBlog, 2026-12-16), la misma del botón de WhatsApp
        if (! $l->responded_at && (int) $l->unanswered_attempts === 0 && PresentacionBlog::aplica($l)) {
            return PresentacionBlog::mensaje($l, $asesor);
        }
        $nombre = explode(' ', (string) LeadSituacion::nombreReal($l))[0] ?: '';
        $contesto = (bool) $l->responded_at;
        // Saludo de persona, no de plantilla (EstiloMensajes, 2026-12-14): sin «Hola, soy…» ni «vi que…»
        // Ya contestó y nos contó de su familia: primero agradecerlo (2026-12-16)
        $inicio = $contesto ? EstiloMensajes::saludo($nombre) . (self::paso($l) <= 2 ? ' Gracias por contarme.' : '') : EstiloMensajes::inicio($nombre, $asesor ? ($asesor->full_name ?: $asesor->name) : null);
        // De dónde llegó de verdad (2026-12-14: decía «calculadora» a quien llegó por un artículo o un formulario)
        $vi = $contesto ? '' : ((($l->payload ?? [])['origen'] ?? '') === 'blog_calculadora_sucesion' ? ' Me llegó tu consulta desde nuestra calculadora de sucesión.' : ' ' . EstiloMensajes::origen($l, str_starts_with((string) $l->source_page, '/blog') ? '' : null) . '.')
            . (self::intencion($l) === 'vender' ? ' Por lo que indicaste ahí, piensan venderla: eso se puede ir preparando mientras avanza la sucesión.' : '');
        $colonia = LeadResumen::colonia($l);

        $cuerpo = match (self::paso($l)) {
            1 => "{$vi} Cada familia lo resuelve distinto; para orientarte, una sola pregunta: ¿la idea es conservar la propiedad, ponerla a nombre de los herederos o venderla una vez regularizada?",
            2 => $vi . ' ' . self::preguntaDato($l, self::faltantes($l)[0]),
            3 => ' Con lo que me cuentas, ' . self::camino($l) . '. Te dejo una guía corta de tu caso: «' . GuiasLeads::paraLead($l)['titulo'] . "».\n" . GuiasLeads::url(GuiasLeads::paraLead($l)['slug'], $l)
                . "\n\nSi les sirve, los pongo en contacto con el notario con el que trabajamos para que les cotice. ¿Te lo conecto?",
            4 => self::rama($l) === 'regularizacion'
                ? ' Por lo que me cuentas, son varios trámites: ' . self::tramites($l) . '. Si prefieren no andar ustedes de un lado a otro, nosotros lo coordinamos con el notario y les vamos avisando cada paso. ¿Les preparo una propuesta para su caso?'
                : (self::intencion($l) === 'vender'
                ? ' Como piensan venderla, la venta se puede preparar mientras avanza la sucesión, para no perder meses. Un paso útil es saber cuánto vale hoy: te preparo una opinión de valor sin costo' . ($colonia ? ", con lo que se está vendiendo en {$colonia}" : '') . '. ¿Te interesa?'
                : ' Para decidir entre conservarla o venderla ayuda saber cuánto vale hoy y cuánto le quedaría a cada uno. Si quieren, les preparo una opinión de valor sin costo; no los compromete a nada. ¿Te la preparo?'),
            5 => self::rama($l) === 'regularizacion'
                ? ' Ya tengo la propuesta para coordinar la sucesión y los papeles de su caso. ¿Te la explico en una llamada de 10 minutos' . (($h = HorariosVisita::frase($asesor)) ? ", {$h}" : '') . ', o prefieres que te la mande por aquí?'
                : ' Para tu opinión de valor necesito conocer la casa unos 30 minutos, de preferencia con todos los que deciden. ' . (($h = HorariosVisita::frase($asesor)) ? "¿Les queda {$h}?" : '¿Qué día de esta semana les acomoda?'),
            default => self::marca($l, 'contrato')
                ? ' Te cuento cómo va su trámite y lo que sigue. ¿Tienes un momento?'
                : ' Si les surge alguna duda con el notario o con los papeles, aquí estoy. ¿Cómo van con el trámite de la sucesión?',
        };

        return trim($inicio . preg_replace('/^ +/', ' ', $cuerpo));
    }

    /** Los trámites de su caso, en una frase (para que vean el trabajo antes de ofrecer coordinarlo). */
    public static function tramites(FormSubmission $l): string
    {
        $d = self::datos($l);
        $t = [];
        if (($d['albacea'] ?? null) !== 'si') {
            $t[] = 'nombrar albacea';
        }
        if (($d['discapacidad'] ?? null) === 'si') {
            $t[] = 'nombrar apoyos para quien lo necesite';
        }
        $t[] = (($d['mayores'] ?? null) === 'no' || ($d['de_acuerdo'] ?? null) === 'no') ? 'la sucesión ante el juez' : 'la sucesión ante notario';
        if (($d['escritura'] ?? null) !== 'familia') {
            $t[] = 'ubicar o reponer la escritura';
        }
        $t[] = 'poner predial y agua a nombre de quien corresponda';
        $ultimo = array_pop($t);

        return implode(', ', $t) . ' y ' . $ultimo;
    }

    /** Cuándo esperan terminar la sucesión (Y-m-d) o null. */
    public static function finEstimado(FormSubmission $l): ?string
    {
        return ($l->payload ?? [])['ruta_herencia']['fin_estimado'] ?? null;
    }

    /** El mensaje para cuando ya debió terminar: qué harán con la casa (habitarla, rentarla o venderla). */
    public static function mensajeFin(FormSubmission $l): string
    {
        $nombre = explode(' ', (string) LeadSituacion::nombreReal($l))[0] ?: '';

        return EstiloMensajes::saludo($nombre) . ' ¿Cómo quedó la sucesión? ¿Ya está la adjudicación? '
            . 'Si ya tienen la casa a su nombre, ¿la van a habitar, la quieren rentar o están pensando en venderla? Con gusto les ayudo con lo que decidan.';
    }

    /** La pregunta del paso 2, con el porqué (para que no se sienta interrogatorio). */
    public static function preguntaDato(FormSubmission $l, string $dato): string
    {
        $testamento = (($l->payload ?? [])['con_testamento'] ?? '') === 'si';

        return match ($dato) {
            'testamento' => 'Para orientarte bien, porque cambia todo el camino: ¿dejó testamento o no llegó a hacerlo?',
            'de_acuerdo' => 'Si todos los herederos están de acuerdo, casi siempre se resuelve ante notario, sin juicio. ¿En qué punto van: ya lo platicaron entre ustedes o todavía lo están viendo?',
            'mayores' => 'Una pregunta más, porque cambia el trámite: ¿todos los herederos son mayores de edad?',
            'escritura' => 'Con una copia de la escritura basta para empezar, y si no aparece también hay forma. ¿Saben quién la tiene?',
            'ubicacion' => 'Para revisar qué tiene el inmueble (uso de suelo y catastro), ¿me compartes dónde está? Con calle, número y colonia, o con la cuenta catastral que viene en la boleta del predial.',
            default => $testamento
                ? '¿El testamento nombra albacea, o ya saben quién llevará el trámite?'
                : '¿Ya pensaron quién sería el albacea, es decir, quien lleva el trámite por la familia?',
        };
    }

    /** Para el prompt de la respuesta con IA: en qué paso va y qué toca. */
    public static function textoParaIA(FormSubmission $l): string
    {
        $n = self::paso($l);
        if ($n === 6 && self::marca($l, 'contrato')) {
            return 'RUTA DE HERENCIA: contrató la regularización con nosotros. Responde como su gestor: avance del trámite y siguiente paso; NO ofrezcas vender.';
        }
        if ($n === 6) {
            return 'RUTA DE HERENCIA: completa' . (self::hayOportunidad($l) ? '' : ' (quieren conservar o solo resolver: NO ofrezcas vender)') . '. Solo acompaña: pregunta cómo van, sin ofrecer nada.';
        }
        $pasos = self::pasosPara($l);
        $t = "RUTA DE HERENCIA (manda sobre lo demás): va en el paso {$n} de 5, «" . $pasos[$n]['titulo'] . '». Objetivo: ' . $pasos[$n]['objetivo'];
        if ($n === 2) {
            $t .= ' La pregunta que sigue (solo esta): ' . self::preguntaDato($l, self::faltantes($l)[0]);
        }
        if ($n === 3) {
            $t .= ' Su camino: ' . self::camino($l) . '.';
        }
        if (! self::hayOportunidad($l) && self::intencion($l) !== null) {
            $t .= ' Quieren conservarla o solo resolver: nunca hables de vender ni de opinión de valor; lo que se les ofrece es que coordinemos la regularización (los honorarios se cotizan por caso, aparte de los gastos del notario: NUNCA des una cifra; si preguntan cuánto cuesta, di que se la preparamos según su caso).';
        }

        return $t;
    }
}
