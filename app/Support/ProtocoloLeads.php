<?php

namespace App\Support;

use App\Models\FormSubmission;

/**
 * Procedimiento por tipo de lead (2026-12-09, docs/funcionalidades/procedimientos-leads.md).
 *
 * UNA sola fuente para dos cosas que deben decir lo mismo:
 *  1. el Manual de procedimientos (Ayuda → «Cómo atender cada tipo de lead»; el .md se GENERA de aquí con
 *     `php artisan leads:manual-procedimientos` y un test verifica que esté al día), y
 *  2. la respuesta sugerida con IA (LeadSituacion::texto agrega textoParaIA()), que propone SIEMPRE el siguiente
 *     paso del procedimiento.
 * Reglas comunes: primer contacto el mismo día; nunca precios ni valores por WhatsApp; el valor de un predio se
 * entrega en persona; comisión 5 %; «opinión de valor», nunca «valuación gratuita».
 */
class ProtocoloLeads
{
    /** Quién contesta según el reparto (RepartoLeads). */
    public const QUIEN = [
        'sitio' => 'Coordinadora de atención (leads del sitio)',
        'ventas' => 'Ventas y rentas (preguntas por un inmueble publicado)',
        'broker' => 'El broker directamente',
    ];

    /**
     * @var array<string, array{nombre: string, llega: string, quien: string, busca: string, objetivo: string,
     *   mensaje: string, despues: string[], nunca: string[], broker: string[]}>
     */
    public const CASOS = [
        'predio_vende' => [
            'nombre' => 'Vende a desarrolladora',
            'llega' => 'Formulario de homedelvalle.mx/vende-a-desarrolladora: escribió calle y número, vio cuántos departamentos permite su predio y dejó nombre y WhatsApp.',
            'quien' => 'sitio',
            'busca' => 'Saber cuánto vale su casa como terreno. Ya cree que puede valer más; te buscó a ti.',
            'objetivo' => 'Agendar la VISITA DE DIAGNÓSTICO (unos 30 minutos) para entregarle después, por escrito, cuánto vale como terreno. Proponer dos horarios.',
            'mensaje' => 'Buenas tardes, {nombre}. Te saluda {asesor}, de Home del Valle. Revisé el análisis de tu predio en {calle}: tiene potencial para las constructoras con las que trabajamos. Para entregarte cuánto vale como terreno necesito ver el frente y las colindancias, unos 30 minutos. ¿Te queda {horario 1} o {horario 2}?',
            'despues' => [
                'Visita: escucha, revisa frente y papeles, llévate boleta predial y copia de escritura, cierra con fecha de entrega.',
                'Entrega en persona: ficha con SEDUVI, valor como casa vs. como terreno, 3 rutas, neto en mano. Cierre con el Acuerdo de Representación.',
                'Si eligió «saber cuánto vale»: la misma visita, sin presión («así sabes con qué cuentas»).',
            ],
            'nunca' => ['Dar precio, valor o rango por WhatsApp o teléfono.', 'Nombrar a las constructoras de la cartera.'],
            'broker' => ['Agendó la visita.', 'Ya tiene una oferta de una constructora.', 'Es herencia con varios herederos.'],
        ],
        'predio_analiza' => [
            'nombre' => 'Analiza tu predio',
            'llega' => 'Herramienta homedelvalle.mx/analiza-tu-predio (desde el blog o el sitio): vio la zonificación de su predio y, al dejar sus datos, el análisis completo. Dijo su relación con el predio y si piensa vender.',
            'quien' => 'sitio',
            'busca' => 'Entender el potencial de su predio. Puede estar explorando, heredando o pensando en vender.',
            'objetivo' => 'Ganar su confianza desde el principio: que vea que YA estamos trabajando en el análisis de su predio (para una opinión de valor más precisa), sin forzarlo a una llamada. Primer contacto en menos de 2 horas hábiles (prometimos menos de 24); la llamada, videollamada o cita se OFRECEN (puede vivir en otro estado), no se imponen en el primer mensaje. Si piensa vender pronto: llevarlo a la revisión de diagnóstico. Si solo quiere saber: ofrecerle la revisión sin costo cuando quiera, sin presión. Su secuencia depende de lo que dijo (vende pronto: días 0·1·3·7·14; más adelante: 0·4·10·21; solo saber: 0·7·21) y cada toque lleva un dato de su predio o material útil. Si es heredero: atiende lo que pidió (su predio); la herencia es contexto, no se le lleva a la sucesión. Si él la saca o ya hablan de vender, dile que no impide avanzar: se resuelve en paralelo y Ana Laura los orienta (📞 Modo llamada).',
            'mensaje' => 'Buenas tardes, {nombre}. Te saluda {asesor}, de Home del Valle. Estoy revisando el análisis de tu predio que hiciste en nuestro sitio: {un dato de su predio, sin pesos}. Hay algunos aspectos del terreno que me gustaría complementar para prepararte una opinión de valor más precisa. {UNA pregunta fácil que se conteste en un renglón, p. ej. «Catastro registra 351 m² construidos, de 1972: ¿la casa sigue así o tiene alguna ampliación?». Sin pedir llamada.}',
            'despues' => ['Igual que «Vende a desarrolladora»: revisión (visita o videollamada con fotos), entrega y Acuerdo.', 'Si no contestó al terminar su secuencia: nutrición (un artículo útil al mes) y recordatorio (2, 3 o 6 meses según lo que dijo).'],
            'nunca' => ['Dar precio o valor.', 'Presionar con una cita si dijo que solo quiere saber.'],
            'broker' => ['Agendó la visita.', 'Predio grande o de alto potencial aunque no quiera visita.'],
        ],
        'predio_chico' => [
            'nombre' => 'Predio chico: venderlo como casa',
            'llega' => 'Usó Analiza tu predio o Vende a desarrolladora, pero su terreno es chico (menos de 250 m² o menos de 6 departamentos): hoy no es perfil de constructora.',
            'quien' => 'sitio',
            'busca' => 'Saber si una constructora le compraría y cuánto vale. Espera oír «sí»: hay que decirle la verdad con una buena noticia.',
            'objetivo' => 'Decirle con honestidad que hoy no es perfil de constructora, que casas como la suya tienen mercado entre familias e inversionistas y suelen valer más como casa, y pedirle los datos (m² de terreno y construcción, recámaras, baños, conservación, fotos) para una OPINIÓN DE VALOR PRELIMINAR sin costo. El rango va solo en el PDF; luego la visita de 30 minutos para afinarla.',
            'mensaje' => 'Buenas tardes, {nombre}. Te saluda {asesor}, de Home del Valle. Revisé tu predio con calma y te soy directo: por su tamaño, hoy no es el perfil que buscan las constructoras. La buena noticia es que casas como la tuya en {colonia} tienen buen mercado entre familias e inversionistas, y suelen valer más vendidas como casa. Si me compartes unos datos (metros de terreno y construcción, recámaras, baños, conservación y unas fotos), te preparo sin costo una opinión de valor preliminar. ¿Me los mandas por aquí?',
            'despues' => [
                'Si no quiere dar datos: «📄 Panorama de valor» desde su ficha (rango amplio con catastro y el Observatorio, en su página con liga personal) y el gancho: si su casa tiene más metros o está remodelada, sube; con fotos, la opinión específica.',
                'Con sus datos: opinión de valor preliminar como casa, en RANGO y marcada preliminar; se manda en PDF con su liga (nunca el número en el chat).',
                'Al entregarla: «el número fino depende del estado; lo afinamos en una visita de 30 minutos» con dos horarios.',
                'Pregunta por sus colindantes: si un vecino también vende, juntos sí pueden interesar a una constructora (y es otro predio para Prospección).',
                'Si no vende ahora: nutrición por correo y relación a largo plazo.',
            ],
            'nunca' => ['Decir que su predio «no sirve»: hoy no es perfil de constructora, pero tiene otro mercado.', 'Dar precio o rango por WhatsApp o teléfono: solo en el documento.', 'Prometer que una constructora lo compraría.'],
            'broker' => ['Un vecino también quiere vender (posible fusión de predios).', 'Agendó la visita.'],
        ],
        'predio_carta' => [
            'nombre' => 'Respondió la carta «Al propietario»',
            'llega' => 'Escaneó el QR de la carta (página de «usted» con sus números) o escribió por WhatsApp con la referencia (ej. MSC-59740A).',
            'quien' => 'sitio',
            'busca' => 'Entender lo que le dijimos de su casa. Nosotros lo buscamos: hay que generar confianza.',
            'objetivo' => 'Agendar la VISITA DE DIAGNÓSTICO con dos horarios, hablándole de «usted» y agradeciendo que respondió.',
            'mensaje' => 'Buenas tardes, {nombre}. Le saluda {asesor}, de Home del Valle; gracias por responder a nuestra carta sobre su casa en {calle}. Para decirle cuánto vale como terreno necesito ver el frente y las colindancias, unos 30 minutos. ¿Le acomoda {horario 1} o {horario 2}?',
            'despues' => ['Mismo método del manual «Captar exclusivas por carta»: visita, entrega y Acuerdo.', 'El predio pasa solo a Interesado; muévelo a Visita y a Entrega en Prospección.'],
            'nunca' => ['Tutearlo si no lo hace él.', 'Dar precio o valor.', 'Insistir si pide no recibir más cartas: márcalo Descartado.'],
            'broker' => ['Agendó la visita.', 'Pide hablar con «el encargado».'],
        ],
        'sucesion' => [
            'nombre' => 'Herencia (calculadora de sucesión y artículos de herencias)',
            'llega' => 'Usó la calculadora de costo de sucesión o dejó sus datos en un artículo de herencias. Ya vio cuánto le costaría la sucesión.',
            'quien' => 'sitio',
            'busca' => 'Resolver la herencia: qué camino le toca, cuánto tarda, qué papeles necesita. Todavía NO está decidiendo vender.',
            'objetivo' => 'Que CONTESTE y empiece a confiar. Se sigue la RUTA DE LA HERENCIA (ficha del lead → 🧭): 1) qué quieren hacer con la propiedad, 2) su situación familiar y de papeles, 3) orientación, 4) solo si quieren vender o no saben: opinión de valor, 5) reunión y Acuerdo. Cada mensaje: una idea útil y UNA pregunta.',
            'mensaje' => 'Buenas tardes, {nombre}. Te saluda {asesor}, de Home del Valle. Me llegó tu consulta desde la calculadora de sucesión de nuestro sitio. Cada familia lo resuelve distinto, así que antes de orientarte te hago una sola pregunta: ¿la idea es conservar la propiedad, ponerla a nombre de los herederos o venderla una vez que esté regularizada? {Si ya lo dijo en la calculadora, sáltala y haz la pregunta del paso 2.}',
            'despues' => [
                'Paso 1 · Qué quieren hacer: conservarla, solo resolver la sucesión (ponerla a su nombre) o venderla. Regístralo en la ruta.',
                'Paso 2 · Su situación, UNA pregunta por mensaje, con el porqué ANTES de la pregunta: «si todos están de acuerdo, casi siempre se resuelve ante notario, sin juicio; ¿en qué punto van entre los herederos?» → ¿todos son mayores de edad? («porque cambia el trámite») → ¿quién tiene la escritura? («con una copia basta para empezar») → ¿hay albacea? Y en algún punto, dónde está el inmueble: de preferencia la dirección exacta (calle, número y colonia) o la cuenta catastral de la boleta del predial, para consultarlo en SEDUVI (🏠 El inmueble, en 📞 Modo llamada).',
                'Paso 3 · Orientación: su camino en una frase (ante notario o ante juez, papeles), la guía de su caso (Leads → 📘 Guías y herencias; pregunta si la quiere por WhatsApp o por correo) y, si les sirve, el contacto del notario. Marca «Ya lo orienté».',
                'Conservar o solo resolver → rama REGULARIZACIÓN. Paso 4: ya que vieron lo que implica, ofrecer que nosotros coordinemos con el notario la sucesión y los papeles («¿Les preparo una propuesta para su caso?»), sin precio en el mensaje. Paso 5: propuesta con los honorarios cotizados para su caso (aparte de los gastos del notario; sin costo si vendemos el inmueble), explicarla en una llamada de 10 minutos y cerrar el contrato. Nunca se les ofrece vender.',
                'En las dos ramas: pregunta cuándo esperan terminar la sucesión y anótalo; ese día llega la tarea para preguntar qué harán con la casa (habitarla, rentarla o venderla).',
                'Paso 4 · Solo si quieren vender o aún no saben: opinión de valor sin costo («cuánto vale hoy y cuánto le quedaría a cada uno»). Quieren vender: sucesión, regularización y venta como un solo proyecto.',
                'Paso 5 · Reunión: conocer el inmueble con TODOS los que deciden (dos horarios), entregar la opinión de valor y proponer el Acuerdo de Representación.',
            ],
            'nunca' => ['Ofrecer opinión de valor ni hablar de vender antes del paso 4, ni a quien quiere conservar (a ellos se les ofrece la regularización).', 'Dar una cifra de honorarios: se cotizan por caso (anótalo en el Panorama de su caso).', 'Hacer dos preguntas en el mismo mensaje o pedir documentos al principio.', 'Repetir la cifra de la calculadora.', 'Dar cifras de ISR o ISAI: las calcula el notario.', 'Meter prisa («se vence», «aprovecha»): en una herencia se siente como presión.'],
            'broker' => ['Los herederos ya hablan de vender.', 'Hay diferencias entre herederos.'],
        ],
        'calculadora_valor' => [
            'nombre' => '¿Cuánto vale tu inmueble? (calculadora)',
            'llega' => 'Usó homedelvalle.mx/cuanto-vale-mi-inmueble: vio el precio por m² de su colonia y, al dejar sus datos, un rango de ±10 %.',
            'quien' => 'sitio',
            'busca' => 'Saber el valor real de su departamento o casa para decidir.',
            'objetivo' => 'Ofrecer la OPINIÓN DE VALOR completa (comparables, precios de salida y neto en mano), sin costo, con una visita o llamada breve. Si solo quiere saber: avisos mensuales del precio de su colonia. Si piensa rentar: la renta estimada.',
            'mensaje' => 'Buenas tardes, {nombre}. Te saluda {asesor}, de Home del Valle. Me llegó tu consulta sobre el valor de tu inmueble, desde nuestro sitio. El rango que viste se afina con 3 datos que no ve la calculadora (piso, estado y vista). ¿Te preparo tu opinión de valor completa, sin costo?',
            'despues' => ['Opinión de Valor en el CRM y entrega (PDF y explicación).', 'Si decide vender: Acuerdo de Representación y publicación.'],
            'nunca' => ['Repetir el rango como novedad ni dar el valor exacto por WhatsApp.', 'Presionar si dijo que solo quiere saber.'],
            'broker' => ['Quiere vender en los próximos meses.'],
        ],
        'vendedor' => [
            'nombre' => 'Quiere vender (venta tradicional)',
            'llega' => 'Formularios de venta del sitio (Vende tu propiedad, valuación rápida del blog, artículos del proceso de venta).',
            'quien' => 'sitio',
            'busca' => 'Saber cuánto vale su inmueble y cómo venderlo bien.',
            'objetivo' => 'Ofrecer la OPINIÓN DE VALOR gratuita y agendar la visita al inmueble (dos horarios).',
            'mensaje' => 'Buenas tardes, {nombre}. Te saluda {asesor}, de Home del Valle. Recibí tu solicitud para vender tu {tipo} en {colonia}. Para darte tu opinión de valor necesito verlo unos 30 minutos. ¿Te queda {horario 1} o {horario 2}?',
            'despues' => ['Visita, Opinión de Valor, precio de salida y Acuerdo de Representación.', 'Si es casa con terreno grande: revisar si vale más como predio (Analiza tu predio).'],
            'nunca' => ['Dar un precio sin la opinión de valor.', 'Prometer un precio para conseguir la exclusiva.'],
            'broker' => ['Agendó la visita.', 'Casa vieja con terreno grande (posible predio).'],
        ],
        'propietario_renta' => [
            'nombre' => 'Quiere rentar su inmueble',
            'llega' => 'Formularios y artículos de renta del sitio (rentar mi inmueble).',
            'quien' => 'sitio',
            'busca' => 'Rentar su inmueble bien: en cuánto, a quién y con qué garantía.',
            'objetivo' => 'Dar valor primero y ofrecer la PROPUESTA DE SERVICIOS de renta. La dirección exacta y los datos para darlo de alta se piden cuando conteste.',
            'mensaje' => 'Buenas tardes, {nombre}. Te saluda {asesor}, de Home del Valle; trabajamos rentas en {colonia}. Te ayudamos a rentarlo bien: precio correcto, inquilino revisado y contrato con garantía. ¿Te mando nuestra propuesta de servicios?',
            'despues' => ['Propuesta de servicios, datos del inmueble, visita y fotos.', 'Pasa a ventas y rentas para publicar y atender inquilinos.'],
            'nunca' => ['Hablar de vender: quiere rentar.', 'Pedir datos en el primer mensaje.'],
            'broker' => ['Contesta con interés: pasarlo a ventas y rentas.'],
        ],
        'comprador' => [
            'nombre' => 'Busca comprar',
            'llega' => 'Formulario de búsqueda para comprar (dejó qué busca, zona y presupuesto) o «Te aviso de opciones parecidas».',
            'quien' => 'sitio',
            'busca' => 'Encontrar el inmueble correcto sin perder tiempo.',
            'objetivo' => 'Prometer 3 a 5 OPCIONES CURADAS en máximo 72 horas y confirmar lo que falte (forma de pago o tiempos, si no lo dijo).',
            'mensaje' => 'Buenas tardes, {nombre}. Te saluda {asesor}, de Home del Valle. Recibí lo que buscas en {zona}. Te comparto de 3 a 5 opciones curadas en máximo 72 horas. ¿Lo compras con crédito o de contado?',
            'despues' => ['Opciones que le cuadran (ficha del cliente), visitas y oferta desde el Portal.', 'Pasa a ventas y rentas.'],
            'nunca' => ['Mandar listas largas sin filtrar.', 'Volver a preguntar lo que ya puso en el formulario.'],
            'broker' => ['Quiere ofertar.'],
        ],
        'arrendatario' => [
            'nombre' => 'Busca rentar',
            'llega' => 'Formulario de búsqueda para rentar (zona, presupuesto, recámaras).',
            'quien' => 'sitio',
            'busca' => 'Encontrar dónde vivir a tiempo.',
            'objetivo' => 'Prometer 3 a 5 OPCIONES CURADAS en máximo 72 horas y confirmar fecha de mudanza o garantía (póliza o aval).',
            'mensaje' => 'Buenas tardes, {nombre}. Te saluda {asesor}, de Home del Valle. Recibí lo que buscas en {zona}. Te comparto de 3 a 5 opciones en máximo 72 horas. ¿Para cuándo te quieres mudar?',
            'despues' => ['Opciones, visitas y apartado: trato de renta.', 'Pasa a ventas y rentas.'],
            'nunca' => ['Prometer un inmueble sin confirmar que sigue disponible.'],
            'broker' => ['Quiere apartar.'],
        ],
        'portal' => [
            'nombre' => 'Pregunta por un inmueble publicado (portales o el sitio)',
            'llega' => 'Inmuebles24 y otros portales (por correo), EasyBroker, o el formulario de la ficha de un inmueble en homedelvalle.mx: preguntó por un departamento o casa que publicamos, en venta o renta.',
            'quien' => 'ventas',
            'busca' => 'Saber si sigue disponible y verlo.',
            'objetivo' => 'CONCRETAR LA VISITA: el gancho del inmueble (si lo tiene) y dos horarios libres. Si ya no está disponible, ofrecer opciones parecidas.',
            'mensaje' => 'Buenas tardes, {nombre}. Te saluda {asesor}, de Home del Valle; gracias por tu interés en {inmueble}. {Gancho del inmueble}. ¿Te queda verlo {horario 1} o {horario 2}?',
            'despues' => ['Visita y opinión del visitante: la app le pide su opinión solo.', 'Oferta (venta) o apartado (renta).'],
            'nunca' => ['Decir que está debajo del mercado si el Observatorio no lo respalda.', 'Ofrecerlo si ya no está disponible.'],
            'broker' => ['Quiere ofertar o apartar.'],
        ],
        'b2b' => [
            'nombre' => 'Constructora o inversionista',
            'llega' => 'Formulario para desarrolladores: dejó qué tipo de predio busca.',
            'quien' => 'broker',
            'busca' => 'Predios que encajen con su proyecto.',
            'objetivo' => 'Entender su PERFIL DE BÚSQUEDA (zona, m², zonificación, tipo de proyecto, presupuesto) en una llamada y sumarlo a la cartera de Constructoras.',
            'mensaje' => 'Buenas tardes, {nombre}. Te saluda {asesor}, de Home del Valle. Recibí lo que buscan en {zona}. Trabajamos predios en Benito Juárez con datos oficiales de zonificación y catastro. ¿Te parece una llamada de 15 minutos para afinar su perfil?',
            'despues' => ['Alta en Constructoras con su perfil.', 'Fichas técnicas de predios que encajen: nunca el análisis interno ni el número exterior.'],
            'nunca' => ['Dar la dirección exacta de un predio sin Acuerdo con el dueño.'],
            'broker' => ['Siempre: lo atiende el broker.'],
        ],
        'broker' => [
            'nombre' => 'Otro asesor inmobiliario',
            'llega' => 'Asesor de otra inmobiliaria (detectado por el CRM o lo dijo él).',
            'quien' => 'broker',
            'busca' => 'Compartir un inmueble o un cliente.',
            'objetivo' => 'Cortesía breve y pasarlo al broker.',
            'mensaje' => 'Buenas tardes, {nombre}. Te saluda {asesor}, de Home del Valle. Con gusto: te comunico con nuestro broker para ver condiciones. ¿Me compartes de qué inmueble o cliente se trata?',
            'despues' => ['El broker define si se comparte la operación.'],
            'nunca' => ['Compartir datos de nuestros clientes o propietarios.'],
            'broker' => ['Siempre.'],
        ],
        'contacto' => [
            'nombre' => 'Consulta general',
            'llega' => 'Contacto del sitio, WhatsApp desde el blog o mensajes que no encajan en otro caso.',
            'quien' => 'sitio',
            'busca' => 'Resolver una duda inmobiliaria.',
            'objetivo' => 'Entender qué necesita y llevarlo al caso correcto (vender, predio, herencia, rentar, buscar).',
            'mensaje' => 'Buenas tardes, {nombre}. Te saluda {asesor}, de Home del Valle. Recibí tu mensaje. {Respuesta breve a su duda}. ¿Es para vender, comprar o rentar?',
            'despues' => ['En cuanto se sepa qué quiere, se sigue el procedimiento de ese caso.'],
            'nunca' => ['Dejarlo sin respuesta por no saber qué es.'],
            'broker' => ['Pregunta algo que no está en los manuales.'],
        ],
    ];

    /** Reglas que aplican a todos los casos (van al inicio del manual). */
    public const REGLAS = [
        'Primer contacto el MISMO DÍA (los de mayor intención, en menos de 1 hora). Primero llamada; si no contesta, WhatsApp.',
        'Corto: 3 o 4 líneas por mensaje y UNA sola pregunta. Preséntate y di de dónde viene el mensaje.',
        'Nunca precios, valores ni rangos por WhatsApp o teléfono. El valor de un predio se entrega en persona, impreso y justificado.',
        'Siempre «opinión de valor», nunca «valuación gratuita». Comisión de venta: 5 %, solo si se vende.',
        'Para proponer una cita, siempre DOS horarios («¿te queda … o …?»), nunca «¿cuándo puedes?».',
        'No preguntes lo que ya dijo en el formulario. Léelo antes de escribir.',
        'Si no contesta: cadencia de la app (día 0, 3, 7 y 14), con algo nuevo en cada mensaje. A los 14 días, nutrición o cierre con motivo.',
        'Todo queda en el CRM: estado, nota y siguiente paso con fecha, o motivo de cierre.',
        'El ofrecimiento de ayuda va antes y el mensaje termina con UNA pregunta abierta («¿en qué punto van…?», «¿qué es lo que más les preocupa?»), nada después de ella: lo último que se lee es lo que invita a contestar. La venta, si se menciona, como opción («si deciden vender»), nunca como propuesta.',
        'Que suene a persona, no a plantilla: saludo según la hora («Buenos días / Buenas tardes / Buenas noches, {nombre}»), «Te saluda {asesor}, de Home del Valle» y de dónde viene en primera persona («Me llegó tu consulta desde…»). Nunca «Hola, soy…», «vi que…», «espero que estés bien», «no dudes en», signos de admiración ni emojis.',
    ];

    public static function caso(FormSubmission $l): string
    {
        $p = $l->payload ?? [];
        $origen = (string) ($p['origen'] ?? '');

        return match (true) {
            $l->lead_tag === 'LEAD_BROKER' => 'broker',
            RepartoLeads::esDePortal($l) => 'portal',
            $l->lead_tag === 'LEAD_ANALIZA_PREDIO' && str_contains($origen, 'Carta') => 'predio_carta',
            // Predio chico (2026-12-17): mismo criterio que «Ideal para constructora» — venta como casa
            in_array($l->lead_tag, ['LEAD_ANALIZA_PREDIO', 'LEAD_PREDIO'], true) && AnalisisPredio::paraConstructora($p) === false => 'predio_chico',
            ($l->lead_tag === 'LEAD_ANALIZA_PREDIO' && ($origen === 'Vende a desarrolladora' || $l->source_page === '/vende-a-desarrolladora'))
                || $l->lead_tag === 'LEAD_PREDIO' => 'predio_vende',
            $l->lead_tag === 'LEAD_ANALIZA_PREDIO' => 'predio_analiza',
            $origen === 'calculadora_valor' => 'calculadora_valor',
            LeadSituacion::tema($l) === 'sucesion' => 'sucesion',
            $l->form_type === 'vendedor_predio' => 'predio_vende',
            in_array($l->form_type, ['vendedor', 'propietario_renta', 'comprador', 'arrendatario', 'b2b'], true) => $l->form_type,
            default => 'contacto',
        };
    }

    /** Bloque para el prompt de la respuesta sugerida: el procedimiento del equipo manda. */
    public static function textoParaIA(FormSubmission $l): string
    {
        $c = self::CASOS[self::caso($l)];

        return "PROCEDIMIENTO DEL EQUIPO PARA ESTE CASO («{$c['nombre']}») — manda sobre cualquier otra indicación:\n"
            . "- Objetivo de este contacto: {$c['objetivo']}\n"
            . "- Guía del primer mensaje (adáptala a su caso; no la copies, y respeta el límite de longitud): {$c['mensaje']}\n"
            . '- Nunca: ' . implode(' ', $c['nunca']);
    }

    /** Manual de procedimientos en markdown (lo escribe `leads:manual-procedimientos`). */
    public static function manualMarkdown(): string
    {
        $md = "# Cómo atender cada tipo de lead: el manual de procedimientos\n\n"
            . "Qué hacer con cada lead según de dónde llegó: quién lo atiende, qué busca la persona, cuál es el objetivo del primer contacto, qué escribir y qué sigue. Es la misma guía que sigue la **respuesta sugerida con IA** del CRM y de la app, así que lo que propone la IA y lo que dice este manual siempre cuadran. Descárgalo con **⬇ Descargar en PDF**.\n\n"
            . "> Los mensajes son guías: adáptalos a cada persona. Las {llaves} se llenan con sus datos. Los horarios los propone la app.\n\n"
            . "## Reglas para todos los casos\n";
        foreach (self::REGLAS as $r) {
            $md .= "- {$r}\n";
        }
        $md .= "\n## Quién atiende qué\n| Caso | Lo atiende |\n|---|---|\n";
        foreach (self::CASOS as $c) {
            $md .= "| {$c['nombre']} | " . self::QUIEN[$c['quien']] . " |\n";
        }
        $md .= "\nEl reparto se cambia en **Leads → 🔀 Reparto automático**. Lo que no es del sitio ni de portales (constructoras, otros asesores) lo atiende el broker.\n";
        foreach (self::CASOS as $key => $c) {
            $md .= "\n---\n\n## {$c['nombre']}\n"
                . "**Cómo llega:** {$c['llega']}\n\n"
                . "**Qué busca la persona:** {$c['busca']}\n\n"
                . "**Objetivo del primer contacto:** {$c['objetivo']}\n\n"
                . "**Primer mensaje (guía):**\n> {$c['mensaje']}\n\n"
                . "**Paso a paso (el mismo de la tarjeta 🧭 Camino en la ficha del lead):**\n" . CaminoLead::manualDe($key) . "\n"
                . "**Qué sigue:**\n" . implode('', array_map(fn ($x) => "- {$x}\n", $c['despues']))
                . "\n**Nunca:**\n" . implode('', array_map(fn ($x) => "- {$x}\n", $c['nunca']))
                . "\n**Pásalo al broker cuando:**\n" . implode('', array_map(fn ($x) => "- {$x}\n", $c['broker']));
        }

        return $md . "\n---\n\nManuales relacionados: **Atender los leads de «Vende a desarrolladora»**, **Captar exclusivas por carta** y **Coordinadora de atención a propietarios**.\n";
    }
}
