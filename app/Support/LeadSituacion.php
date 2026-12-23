<?php

namespace App\Support;

use App\Models\FormSubmission;
use App\Models\Post;

/**
 * Lee en qué situación está un lead ANTES de pedirle a la IA el primer mensaje
 * (2026-12-02, docs/funcionalidades/ai-respuesta-situacion.md).
 *
 * Antes la IA solo recibía "tipo de lead" + datos sueltos: a quien usó la calculadora de sucesión
 * (5 herederos, sin testamento) le repetía la cifra que ya vio y le ofrecía una opinión de valor —
 * le quería vender a alguien que todavía no resuelve la herencia. Aquí se arma, sin IA y sin datos
 * personales: qué hizo en el sitio, qué está viviendo, qué busca de verdad, qué darle y qué evitar.
 * El teléfono NUNCA sale de aquí: solo el estado probable de su lada.
 */
class LeadSituacion
{
    /** Nombres de respaldo que ponen los formularios cuando el nombre es opcional. */
    public const NOMBRES_GENERICOS = ['Lead del blog', 'Sin nombre', 'Lead'];

    /** Ladas → estado (probable: el celular conserva la lada aunque la persona se mude). */
    private const LADAS = [
        '55' => 'CDMX / zona metropolitana', '56' => 'CDMX / zona metropolitana', '33' => 'Jalisco (Guadalajara)', '81' => 'Nuevo León (Monterrey)',
        '222' => 'Puebla', '442' => 'Querétaro', '477' => 'Guanajuato (León)', '461' => 'Guanajuato (Celaya)', '473' => 'Guanajuato',
        '415' => 'Guanajuato (San Miguel de Allende)', '999' => 'Yucatán (Mérida)', '998' => 'Quintana Roo (Cancún)',
        '984' => 'Quintana Roo (Riviera Maya)', '983' => 'Quintana Roo (Chetumal)', '981' => 'Campeche', '993' => 'Tabasco',
        '961' => 'Chiapas', '951' => 'Oaxaca', '228' => 'Veracruz (Xalapa)', '229' => 'Veracruz (puerto)', '744' => 'Guerrero (Acapulco)',
        '747' => 'Guerrero', '777' => 'Morelos (Cuernavaca)', '735' => 'Morelos', '722' => 'Estado de México (Toluca)',
        '771' => 'Hidalgo (Pachuca)', '246' => 'Tlaxcala', '443' => 'Michoacán (Morelia)', '449' => 'Aguascalientes',
        '444' => 'San Luis Potosí', '492' => 'Zacatecas', '618' => 'Durango', '871' => 'Coahuila (Torreón)', '844' => 'Coahuila (Saltillo)',
        '614' => 'Chihuahua', '656' => 'Chihuahua (Cd. Juárez)', '662' => 'Sonora (Hermosillo)', '667' => 'Sinaloa (Culiacán)',
        '669' => 'Sinaloa (Mazatlán)', '664' => 'Baja California (Tijuana)', '686' => 'Baja California (Mexicali)',
        '612' => 'Baja California Sur (La Paz)', '624' => 'Baja California Sur (Los Cabos)', '311' => 'Nayarit', '322' => 'Jalisco (Puerto Vallarta)',
        '312' => 'Colima', '314' => 'Colima (Manzanillo)', '834' => 'Tamaulipas', '833' => 'Tamaulipas (Tampico)', '899' => 'Tamaulipas (Reynosa)',
    ];

    /** Estado probable por la lada, o null si no se sabe. */
    public static function lada(?string $telefono): ?string
    {
        $d = preg_replace('/\D/', '', (string) $telefono);
        if ($d === '') {
            return null;
        }
        if (strlen($d) === 12 && str_starts_with($d, '52')) {
            $d = substr($d, 2);
        } elseif (strlen($d) === 13 && str_starts_with($d, '521')) {
            $d = substr($d, 3);
        } elseif (strlen($d) !== 10) {
            return 'posible número del extranjero';
        }

        return self::LADAS[substr($d, 0, 2)] ?? self::LADAS[substr($d, 0, 3)] ?? null;
    }

    public static function nombreReal(FormSubmission $lead): ?string
    {
        $n = trim((string) $lead->full_name);

        // «Dueño de Pestalozzi 1021»: el nombre que pone la app al pegar el WhatsApp de una carta sin nombre (2026-12-09)
        return $n === '' || in_array($n, self::NOMBRES_GENERICOS, true) || preg_match('/^(Dueño|Dueña|Propietari[oa]) de /iu', $n) ? null : $n;
    }

    /**
     * @return array{hizo: string, situacion: string[], busca: string, dar: string, evitar: string[], pregunta: string, gancho: string, articulo: ?string}
     */
    public static function para(FormSubmission $lead): array
    {
        $p = $lead->payload ?? [];
        $origen = (string) ($p['origen'] ?? '');
        $post = self::articulo($lead);
        $enArticulo = $post ? ' en el artículo «' . $post->title . '»' : '';
        $cluster = BlogCluster::forPost($post) ?? ($p['cluster'] ?? null);

        $s = match (true) {
            $origen === 'blog_calculadora_sucesion' => self::sucesion($p, $enArticulo),
            $lead->lead_tag === 'LEAD_ANALIZA_PREDIO' => self::analizaPredio($p, str_contains($origen, 'Carta')),
            $origen === 'calculadora_valor' => self::calculadoraValor($p),
            in_array($origen, ['blog_cta', 'blog_quick_form'], true) || $post => self::blog($lead, $cluster, $enArticulo, $p),
            default => self::porTipo($lead),
        };

        // De dónde viene el mensaje: lo primero que dice, para que no se sienta invasivo (2026-12-02)
        $esCarta = str_contains($origen, 'Carta');
        // Sin «vi que» (suena a spam): EstiloMensajes::origen, 2026-12-14
        $s['gancho'] = EstiloMensajes::origen($lead, $post ? '' : null);
        $s['articulo'] = $post?->title;

        // Rezago (2026-12-09): pidió información hace días y nadie lo contactó → reconocer la demora sin excusas largas
        $dias = $lead->created_at ? (int) $lead->created_at->diffInDays(now()) : 0;
        if ($dias >= 3 && ! $lead->last_attempt_at && (int) $lead->unanswered_attempts === 0) {
            $s['situacion'][] = "Pidió información hace {$dias} días y NADIE le había respondido: empieza (después de presentarte) con una disculpa breve por la demora (una frase, sin excusas) y dale lo que pidió. "
                . ($dias > 30 ? 'Pasó más de un mes: pregúntale si sigue con la idea antes de proponer una cita.' : '');
        }

        // Datos que dejó: poco dato = quiere informarse sin comprometerse
        $sinNombre = self::nombreReal($lead) === null;
        if ($sinNombre && ! $lead->email) {
            $s['situacion'][] = 'Solo dejó su WhatsApp (ni nombre ni correo): quiere informarse sin comprometerse. Mensaje corto, sin pedirle datos y sin presión.';
        } elseif (! $lead->email) {
            $s['situacion'][] = 'No dejó correo: prefiere WhatsApp y algo ligero.';
        }
        if ($ladaTxt = self::lada($lead->phone)) {
            if (! str_starts_with($ladaTxt, 'CDMX')) {
                $s['situacion'][] = "Su lada es de {$ladaTxt}: probablemente no vive en la Ciudad. Que sepa que todo se puede llevar a distancia (llamada, videollamada, WhatsApp).";
            }
        }
        if ($lead->lead_tag === 'LEAD_ANALIZA_PREDIO' || $origen === 'blog_calculadora_sucesion' || $cluster === BlogCluster::HERENCIAS) {
            $s['evitar'][] = 'NUNCA des valores, precios ni rangos en pesos del inmueble.';
        }

        return $s;
    }

    /** Tema del lead para la nutrición y los mensajes: sucesion|predio|vendedor|renta|busca|general. */
    public static function tema(FormSubmission $lead): string
    {
        $p = $lead->payload ?? [];
        $origen = (string) ($p['origen'] ?? '');
        $cluster = BlogCluster::forPost(self::articulo($lead)) ?? ($p['cluster'] ?? null);

        // Manda LO QUE PIDIÓ (2026-12-21): un heredero que usó «Analiza tu predio» pidió saber de su predio, no orientación
        // de sucesión. Antes «heredero» ganaba y todo (primer mensaje, datos por pedir, guía, nutrición) lo llevaba a herencias.
        return match (true) {
            $origen === 'blog_calculadora_sucesion' => 'sucesion',
            $lead->lead_tag === 'LEAD_ANALIZA_PREDIO' || $lead->form_type === 'vendedor_predio' => 'predio',
            $cluster === BlogCluster::HERENCIAS
                || str_contains((string) ($p['relacion'] ?? ''), 'heredero') || ($p['lead_variant'] ?? null) === 'isr' => 'sucesion',
            $lead->form_type === 'vendedor' => 'vendedor',
            $lead->form_type === 'propietario_renta' => 'renta',
            in_array($lead->form_type, ['comprador', 'arrendatario', 'easybroker', 'inmuebles24', 'interes_inmueble'], true) => 'busca',
            default => 'general',
        };
    }

    /** Qué se le puede mandar por correo según su tema: es la razón para pedirle el correo. */
    public const PRETEXTO_CORREO = [
        'sucesion' => 'la guía paso a paso de la herencia sin testamento (papeles, tiempos y cómo ahorrar)',
        'predio' => 'el resumen de lo que permite construir su predio según su zonificación oficial',
        'vendedor' => 'su opinión de valor en PDF',
        'renta' => 'la propuesta de servicios para rentar su inmueble',
        'busca' => 'las opciones que encajen con lo que busca',
        'general' => 'la información que pidió',
    ];

    /**
     * Datos que faltan para su perfil y CÓMO pedirlos sin que se sienta interrogatorio. Siempre de uno en uno,
     * y nunca en el primer mensaje (solo cuando ya contestó), salvo el correo si se ofrece algo a cambio.
     *
     * @return array<int, array{dato: string, como: string}>
     */
    public static function datosPorPedir(FormSubmission $lead): array
    {
        $p = $lead->payload ?? [];
        $tema = self::tema($lead);
        $out = [];
        if (self::nombreReal($lead) === null) {
            $out[] = ['dato' => 'Nombre', 'como' => 'en cuanto conteste, natural: "Por cierto, ¿con quién tengo el gusto?"'];
        }
        if (! LeadResumen::correoReal($lead->email)) {
            $out[] = ['dato' => 'Correo', 'como' => 'a cambio de algo útil: "Te puedo mandar ' . self::PRETEXTO_CORREO[$tema] . ', ¿a qué correo te lo envío?"'];
        }
        $tieneDireccion = ! empty($p['direccion_escrita']) || ! empty($p['direccion']) || ! empty($p['predio_direccion']) || $lead->inmueble_ciudad;
        $yaSabeAcuerdo = isset(RutaHerencia::datos($lead)['de_acuerdo']);   // lo registró en la ruta (2026-12-14)
        $extra = match ($tema) {
            'sucesion' => [
                ...($yaSabeAcuerdo ? [] : [['dato' => 'Si los herederos están de acuerdo y quién lleva el trámite', 'como' => '"¿En qué punto van entre los herederos?" — define si va ante notario o a juicio.']]),
                ...(InmuebleLead::tieneUbicacion($lead) ? [] : [['dato' => 'Dirección exacta del inmueble (o cuenta catastral)', 'como' => '"Para revisar qué tiene el inmueble (uso de suelo y catastro), ¿me compartes dónde está? Con calle, número y colonia, o la cuenta catastral de la boleta del predial." Con eso se consulta SEDUVI (🏠 El inmueble en 📞 Modo llamada).']]),
            ],
            'predio' => $tieneDireccion ? [] : [['dato' => 'Ubicación del predio', 'como' => '"¿En qué calle está? Con eso te digo qué permite construir." (la calle basta al principio)']],
            'vendedor' => [['dato' => 'Dirección o m² y motivo de venta', 'como' => '"Para la opinión de valor, ¿me compartes la dirección o los m² aproximados?"']],
            'busca' => [['dato' => 'Presupuesto y fecha', 'como' => '"Para mandarte solo lo que encaje: ¿hasta cuánto te gustaría invertir y para cuándo?"']],
            default => [],
        };

        return array_merge($out, $extra);
    }

    /** Bloque de texto para el prompt. */
    public static function texto(FormSubmission $lead): string
    {
        $s = self::para($lead);
        $l = ['DE DÓNDE VIENE EL MENSAJE (solo en el primer mensaje: dilo en la primera frase, justo después de presentarte): «' . $s['gancho'] . '»'
            . ($s['articulo'] ? ' + "en el artículo sobre …" con el TEMA del artículo «' . $s['articulo'] . '» en 3 a 6 palabras (no el título completo)' : '')];
        $l[] = 'Qué hizo en el sitio: ' . $s['hizo'];
        foreach ($s['situacion'] as $x) {
            $l[] = '- ' . $x;
        }
        $l[] = 'Lo que de verdad busca: ' . $s['busca'];
        $l[] = 'Qué darle en este primer mensaje: ' . $s['dar'];
        $l[] = 'Pregunta que conviene (si no viene ya contestada): ' . $s['pregunta'];
        foreach ($s['evitar'] as $x) {
            $l[] = 'Evita: ' . $x;
        }
        // Dónde está el inmueble y dónde vive (UbicacionLead, 2026-12-14)
        if ($ub = UbicacionLead::resumen($lead)) {
            $l[] = 'UBICACIÓN: ' . $ub . '.'
                . (UbicacionLead::viveEn($lead) && UbicacionLead::viveEn($lead) !== 'CDMX' ? ' No vive en la Ciudad: todo se puede llevar a distancia (llamada, videollamada, WhatsApp); no le propongas vernos en persona como primer paso.' : '')
                . (UbicacionLead::inmuebleEnCdmx($lead) === false ? ' El inmueble NO está en la CDMX: no le hables de precios ni colonias de aquí; lo que es igual en todo el país (ISR, sucesión, proceso) sí.' : '');
        }
        // Respondió una carta en papel de casa o departamento (CartasPropietario, 2026-12-14)
        if (! empty(($lead->payload ?? [])['carta'])) {
            $l[] = 'VIENE DE UNA CARTA EN PAPEL que le mandamos: ' . $lead->payload['carta'] . '. Agradécele que respondió, háblale de USTED (la carta va de usted) y ofrece la opinión de valor de su inmueble con una visita breve (dos horarios). No le repitas el precio por m² de la carta.';
        }
        // 2026-12-14: también se capta fuera de BJ — la IA no debe despedirlo ni referirlo
        if ($lead->zona === 'fuera') {
            $l[] = 'ZONA: su inmueble es de FUERA de Benito Juárez. Atiéndelo IGUAL, con el mismo objetivo de su caso (también trabajamos otras colonias de la CDMX). NUNCA le digas que solo trabajamos Benito Juárez ni le ofrezcas referirlo a un colega.';
        }
        // Manual de procedimientos (2026-12-09): el siguiente paso que marca el equipo para este caso
        $l[] = '';
        $l[] = ProtocoloLeads::textoParaIA($lead);
        if (RutaHerencia::aplica($lead)) {
            $l[] = RutaHerencia::textoParaIA($lead);
        }

        return implode("\n", $l);
    }

    public static function articulo(FormSubmission $lead): ?Post
    {
        if ($lead->landing_post_id && $lead->landingPost) {
            return $lead->landingPost;
        }
        if (preg_match('#^/blog/([^/?\#]+)#', (string) $lead->source_page, $m)) {
            return Post::where('slug', $m[1])->first();
        }

        return null;
    }

    /**
     * Herencia (calculadora de sucesión). 2026-12-13 (docs/funcionalidades/herencias-seguimiento.md): el primer mensaje
     * cambia según su situación y lo que piensan hacer con el inmueble (pregunta opcional de la calculadora). Nunca vende
     * en el primer mensaje; quien quiere vender recibe el enfoque «sucesión + venta en un solo proyecto».
     */
    private static function sucesion(array $p, string $enArticulo): array
    {
        $conTestamento = ($p['con_testamento'] ?? '') === 'si';
        $sinTestamento = ($p['con_testamento'] ?? '') === 'no';
        $herederos = (int) ($p['num_herederos'] ?? 0);
        $sinEscrituras = ($p['tiene_escrituras'] ?? '') === 'no';
        $int = (string) ($p['intencion_inmueble'] ?? '');
        $sit = [];
        $sit[] = $sinTestamento
            ? 'No hay testamento: es un INTESTADO. Si todos los herederos son mayores de edad y están de acuerdo, se puede tramitar ante notario sin juicio (más rápido y barato); si no hay acuerdo, va a juicio.'
            : 'Hay testamento: la sucesión testamentaria ante notario es el camino corto (falta la adjudicación).';
        if ($herederos >= 2) {
            $sit[] = "Son {$herederos} herederos: lo que más frena estas herencias es ponerse de acuerdo entre todos (quién lleva el trámite, quién paga, qué hacer con el inmueble).";
        }
        $sit[] = $sinEscrituras
            ? 'No tiene escrituras: primero hay que saber qué documentos existen de la casa y regularizarla; es lo que más tiempo toma.'
            : 'Tiene escrituras: el trámite parte de una base sana.';
        if ($int !== '') {
            $sit[] = 'Sobre el inmueble dijo: ' . (['vender' => 'QUIEREN VENDERLO.', 'conservar' => 'quieren CONSERVARLO.', 'resolver' => 'solo quieren RESOLVER la sucesión (ponerla a su nombre).', 'no_sabemos' => 'AÚN NO SABEN qué hacer.'][$int] ?? $int);
        }
        $sit[] = 'YA VIO en pantalla cuánto le costaría la sucesión: no se lo repitas.';

        // El ángulo del primer mensaje según la situación (tabla acordada con Alejandro, 2026-12-13)
        [$dar, $pregunta] = match (true) {
            // 2026-12-14 (Alejandro): ofrecer acompañar en cada etapa, la venta como opción («si deciden vender»), y una pregunta ABIERTA
            $int === 'vender' => ['Ofrecer acompañarlos en cada etapa (la sucesión, los papeles y, si deciden vender, la venta, que se puede ir preparando al mismo tiempo). Que la venta suene a opción, no a propuesta.',
                $herederos >= 2 ? '¿en qué punto van: ya lo platicaron entre los herederos o todavía lo están viendo?' : '¿en qué punto va el trámite de la sucesión?'],
            // Ruta de herencia, paso 1 (2026-12-13): sin intención, la pregunta es qué quieren hacer (abre 3 caminos sin presionar)
            $int === '' => ['Una frase que muestre que entiendes su caso (cada familia lo resuelve distinto; hay alternativas según su situación), sin repetir la cifra.',
                '¿la idea es conservar la propiedad, ponerla a nombre de los herederos o venderla una vez que esté regularizada?'],
            $int === 'no_sabemos' => ['Tranquilizar: no tienen que decidir nada hoy; ofrecerle una guía corta con sus opciones para platicarlo en familia.', '¿te mando una guía corta de sus opciones?'],
            $sinEscrituras => ['Explicarle que lo primero es saber qué papeles existen de la casa, y ofrecer revisarlo juntos en una llamada breve, sin costo.', '¿qué documentos de la casa tienen a la mano (escritura, boleta de predial, algún contrato)?'],
            $conTestamento => ['Con testamento el camino es más sencillo: falta la adjudicación ante notario. Ofrecer explicarle el paso a paso en una llamada breve.', '¿en qué punto van: ya tienen notario o apenas empiezan?'],
            $herederos >= 2 => ['En su caso el camino suele ser ante notario si todos están de acuerdo; ofrecer explicarle el paso a paso en una llamada breve, sin costo.', '¿cómo van con el tema entre los herederos?'],
            default => ['Una orientación concreta sobre SU caso (el camino que le toca, en una frase) y ofrecer explicarle el paso a paso en una llamada breve, sin costo ni compromiso.', '¿qué es lo que más les preocupa por ahora?'],
        };
        $guia = GuiasLeads::paraLeadPayload($p);

        return [
            'hizo' => 'Usó la calculadora de costo de sucesión' . $enArticulo . '.',
            'situacion' => $sit,
            'busca' => $int === 'vender'
                ? 'Resolver la herencia Y vender la casa: quiere saber cómo hacerlo sin perder meses ni dinero.'
                : 'Entender cómo resolver la herencia: qué camino le toca, cuánto tarda, qué papeles necesita y por dónde empezar. Todavía NO está decidiendo vender.',
            'dar' => $dar . ($guia ? ' Material de apoyo para mandarle después (si acepta): la guía «' . $guia['titulo'] . '».' : ''),
            'evitar' => array_values(array_filter([
                $int === 'vender' ? 'Ofrecer opinión de valor o hablar de precio en el primer mensaje: primero que conteste y confíe.' : 'Ofrecer opinión de valor, hablar de vender o de compradores/constructoras: aún no es su momento y se siente como venta.',
                'Repetir la cifra de la calculadora.',
                'Pedir documentos o todos sus datos en el primer mensaje.',
            ])),
            'pregunta' => $pregunta,
        ];
    }

    /** Calculadora "¿Cuánto vale tu inmueble?" (2026-12-03): ya vio un rango; lo que sigue es afinarlo, sin presión. */
    private static function calculadoraValor(array $p): array
    {
        $int = (string) ($p['intencion'] ?? '');
        $sit = [(isset($p['rango_visto']) ? "Vio en pantalla un rango de {$p['rango_visto']}" : 'Usó la calculadora de valor') . " para su " . mb_strtolower((string) ($p['tipo_inmueble'] ?? 'inmueble'))
            . (isset($p['m2']) ? " de {$p['m2']} m²" : '') . (isset($p['colonia']) ? " en {$p['colonia']}" : '') . ': no se lo repitas como novedad.'];
        if ($int !== '') {
            $sit[] = "Sobre qué piensa hacer dijo: «{$int}».";
        }
        $pronto = str_contains($int, 'próximos 6 meses');
        $renta = str_contains($int, 'rentarlo');
        $soloSaber = str_contains($int, 'solo quiero saber');

        return [
            'hizo' => 'Usó la calculadora «¿Cuánto vale tu inmueble?» del sitio.',
            'situacion' => $sit,
            'busca' => match (true) {
                $renta => 'Saber cuánto podría rentar su inmueble y si le conviene más rentar o vender.',
                $soloSaber => 'Tener una idea del valor de su inmueble, sin plan de vender por ahora.',
                $pronto => 'Vender en los próximos meses al mejor precio y con un proceso claro.',
                default => 'Conocer el valor real de su inmueble para decidir más adelante.',
            },
            'dar' => match (true) {
                $soloSaber => 'Ofrecerle mandarle cada mes cómo va el precio en su colonia, sin compromiso.',
                $renta => 'Ofrecer la renta estimada y la comparación vender contra rentar en su Opinión de Valor, sin costo.',
                default => 'Ofrecer afinar el valor exacto en su Opinión de Valor completa (comparables, tres precios de salida y lo que le quedaría en mano), sin costo, con una llamada breve o una visita.',
            },
            'evitar' => $soloSaber ? ['Pedir cita o hablar de exclusiva: dijo que solo quiere saber.'] : [],
            'pregunta' => match (true) {
                $soloSaber => 'si le gustaría recibir cada mes cómo va el precio en su colonia',
                $pronto => 'qué día le queda bien para ver el inmueble 15 minutos',
                default => 'qué le gustaría saber primero: el valor exacto o cuánto le quedaría en mano',
            },
        ];
    }

    private static function analizaPredio(array $p, bool $carta): array
    {
        $rel = (string) ($p['relacion'] ?? '');
        $int = (string) ($p['intencion'] ?? '');
        $sit = [];
        if ($carta) {
            $sit[] = 'Le llegó nuestra carta al propietario y escaneó el QR: no nos buscó él, nosotros lo buscamos. Agradece que se tomó el tiempo.';
        }
        if ($rel !== '') {
            $sit[] = "Dijo: «{$rel}».";
        }
        if ($int !== '') {
            $sit[] = "Sobre vender dijo: «{$int}».";
        }
        $soloSaber = str_contains($int, 'solo quiero saber') || str_contains($rel, 'curiosidad');
        $heredero = str_contains($rel, 'heredero');
        $pronto = str_contains($int, 'próximos 6 meses');
        if (($p['encontrado_en_seduvi'] ?? '') !== '' && str_starts_with((string) $p['encontrado_en_seduvi'], 'no')) {
            $sit[] = 'Su predio no se encontró en SEDUVI: hay que revisarlo a mano, no afirmes nada de su zonificación.';
        }

        return [
            'hizo' => 'Usó «Analiza tu predio»: vio en pantalla la zonificación de su predio y cuánto se podría construir.',
            'situacion' => $sit,
            'busca' => match (true) {
                $heredero && $pronto => 'Saber si a una constructora le interesaría su predio y cómo sería el proceso. Es heredero: el inmueble puede estar en sucesión, pero eso es contexto, no lo que pidió.',
                $heredero => 'Saber qué permite construir su predio y qué opciones tiene. Es heredero: el inmueble puede estar en sucesión, pero eso es contexto, no lo que pidió.',
                $soloSaber => 'Saber qué tiene en las manos (qué se puede construir), sin intención de vender todavía.',
                $pronto => 'Saber si a una constructora le interesaría su predio y cómo sería el proceso.',
                default => 'Entender el potencial de su predio y sus opciones.',
            },
            // 2026-12-09 (procedimiento): el siguiente paso de un predio es la VISITA de diagnóstico; el valor se entrega en persona
            'dar' => match (true) {
                $pronto || $carta => 'Una lectura breve de lo que su análisis significa (sin pesos) y proponer la visita de diagnóstico de unos 30 minutos para entregarle después, por escrito, cuánto vale como terreno (con los 2 horarios).',
                default => 'Una lectura breve de lo que su análisis significa (sin pesos) y ofrecerle la revisión de su predio sin costo cuando quiera, sin presión.',
            },
            'evitar' => array_merge($pronto || $carta ? [] : ['Presionar con una cita: dijo que por ahora solo quiere saber.'],
                $heredero ? ['Llevar la plática a la sucesión: pidió saber de su PREDIO. La herencia solo si él la menciona o cuando ya hablen de vender (para saber quiénes firman); si sale, dile que no impide avanzar: se resuelve en paralelo.'] : []),
            'pregunta' => $pronto ? 'qué le haría decidir (precio, tiempos, quedarse con un depto)' : 'qué le gustaría saber de su predio',
        ];
    }

    private static function blog(FormSubmission $lead, ?string $cluster, string $enArticulo, array $p): array
    {
        $hizo = 'Dejó su contacto' . $enArticulo . (($p['cta_variant'] ?? '') === 'decidido' ? ' (artículo para quien ya decidió vender)' : '') . '.';
        $base = ['situacion' => [], 'evitar' => []];

        return array_merge($base, match ($cluster) {
            BlogCluster::HERENCIAS => [
                'busca' => 'Resolver un problema de herencia (trámite, impuestos, acuerdo entre herederos). Primero quiere entender, no vender.',
                'dar' => 'Orientación sobre el tema del artículo aplicado a su caso y ofrecer una llamada breve para explicarle su camino.',
                'pregunta' => 'en qué punto está la herencia (hay testamento, ya hay trámite, cuántos herederos)',
                'evitar' => ['Ofrecer opinión de valor o hablar de vender en este primer mensaje.'],
            ],
            BlogCluster::TERRENO_DESARROLLADORA => [
                'busca' => 'Saber si su casa o terreno le interesa a una constructora y cuánto potencial tiene.',
                'dar' => 'Ofrecerle revisar el potencial de su predio (qué permite construir el uso de suelo) y explicarle cómo es vender a una constructora.',
                'pregunta' => 'en qué calle está su predio (sin número exterior si no quiere) o de cuántos m² es el terreno',
            ],
            BlogCluster::PRECIOS_INVERSION => [
                'busca' => 'Entender precios de la zona para decidir (comprar, vender o invertir).',
                'dar' => 'Un dato útil del mercado de la zona que leyó y ofrecer ayudarle con su caso concreto.',
                'pregunta' => 'si lo pregunta para comprar, vender o invertir',
            ],
            BlogCluster::GUIAS_COLONIA => [
                'busca' => 'Conocer la colonia: posiblemente busca dónde vivir o comprar.',
                'dar' => 'Ofrecer ayudarle a encontrar opciones en esa colonia o resolver dudas de la zona.',
                'pregunta' => 'si busca comprar o rentar, y para cuándo',
            ],
            BlogCluster::RENTA_PROPIETARIO => [
                'busca' => 'Rentar su inmueble (departamento o casa) sin problemas: en cuánto, a quién y con qué garantía.',
                'dar' => 'Orientación sobre la duda del artículo y ofrecer decirle en cuánto se renta un inmueble como el suyo en su zona.',
                'pregunta' => 'en qué colonia está y cuántas recámaras tiene',
                'evitar' => ['Hablar de vender: quiere rentar.'],
            ],
            BlogCluster::PROCESO_VENTA => ($p['cta_variant'] ?? '') === 'decidido' ? [
                'busca' => 'Vender su inmueble y entender cómo hacerlo bien.',
                'dar' => 'Ofrecer la opinión de valor gratuita y explicarle cómo trabajamos.',
                'pregunta' => 'para cuándo le gustaría vender',
            ] : [
                'busca' => 'Entender el proceso de venta (pasos, impuestos, papeles) antes de decidir.',
                'dar' => 'Orientación sobre la duda del artículo y ofrecer resolver su caso en una llamada breve.',
                'pregunta' => 'qué es lo que más le preocupa del proceso',
                'evitar' => ['Presionar con una cita o una valuación en el primer mensaje.'],
            ],
            default => self::porTipo($lead),
        }, ['hizo' => $hizo]);
    }

    private static function porTipo(FormSubmission $lead): array
    {
        $t = $lead->form_type;
        [$busca, $dar, $pregunta] = match ($t) {
            'vendedor' => ['Saber cuánto vale su inmueble y si es buen momento para vender.', 'Ofrecer la opinión de valor gratuita.', 'motivo o tiempos de la venta'],
            'vendedor_predio' => ['Saber si su predio le interesa a una constructora.', 'Ofrecer revisar el potencial de su predio y explicarle cómo es vender a una constructora.', 'ubicación aproximada o tamaño del terreno'],
            'comprador' => ['Encontrar el inmueble que busca.', 'Prometer 3-5 opciones curadas en máximo 72 horas.', 'forma de pago o tiempos'],
            'arrendatario' => ['Encontrar dónde rentar.', 'Prometer 3-5 opciones curadas en máximo 72 horas.', 'fecha de mudanza o garantía'],
            'propietario_renta' => ['Rentar su inmueble bien y sin problemas.', 'Ayuda concreta + propuesta de servicios (ver regla de propietario_renta).', 'ninguna obligatoria'],
            'b2b' => ['Oportunidades de inversión o terreno.', 'Ofrecer platicar su perfil de inversión.', 'zona y tamaño que busca'],
            default => ['Resolver una duda inmobiliaria.', 'Respuesta útil a lo que preguntó.', 'qué necesita'],
        };

        return ['hizo' => 'Llenó el formulario de ' . str_replace('_', ' ', (string) $t) . '.', 'situacion' => [], 'busca' => $busca, 'dar' => $dar, 'evitar' => [], 'pregunta' => $pregunta];
    }
}
