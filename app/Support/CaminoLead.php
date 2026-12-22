<?php

namespace App\Support;

use App\Models\Document;
use App\Models\FormSubmission;
use App\Models\Interaction;
use App\Models\User;

/**
 * «🧭 Camino de este lead» (2026-12-17, docs/funcionalidades/camino-del-lead.md). Alejandro: «son muchas situaciones de
 * cómo hay que atender a los leads… necesito un paso a paso en cada perfil… en el perfil del lead para que quien entre
 * sepa cómo manejarlo». Propuesta revisada en el documento «Camino de cada lead».
 *
 *  - UNA fuente: los pasos viven aquí; la ficha, la app y el Manual de procedimientos (ProtocoloLeads::manualMarkdown)
 *    los leen. El caso lo decide ProtocoloLeads::caso (el mismo que usa la respuesta con IA).
 *  - Cada paso avanza SOLO con una señal del CRM (`senal`: le escribió, contestó, visita, opinión entregada, Presentación,
 *    Acuerdo, inmuebles enviados, oferta, trato de renta, publicado, cerrado) o con «✓ Hecho» del asesor
 *    (`payload.camino_hechos`, fecha + quién; nunca se borra nada al deshacer: solo se quita la marca).
 *  - El paso actual es el primero sin hacer DESPUÉS del último hecho (lo anterior cuenta como hecho).
 *  - Herencia: no se duplica la ruta; el camino es RutaHerencia (sus pasos y su rama venta/regularización).
 */
class CaminoLead
{
    /** caso de ProtocoloLeads → camino */
    public const CASO_A_CAMINO = [
        'calculadora_valor' => 'valuacion', 'vendedor' => 'valuacion',
        'predio_vende' => 'predio', 'predio_analiza' => 'predio',
        'predio_chico' => 'predio_chico', 'predio_carta' => 'carta', 'sucesion' => 'herencia',
        'portal' => 'portal', 'comprador' => 'comprador', 'propietario_renta' => 'propietario_renta',
        'arrendatario' => 'arrendatario', 'b2b' => 'b2b', 'broker' => 'broker', 'contacto' => 'contacto',
    ];

    /** Pasos por camino: titulo, hacer, señal que lo marca solo (null = «✓ Hecho»), herramienta. */
    public const CAMINOS = [
        'valuacion' => [
            ['titulo' => 'Contacto el mismo día', 'hacer' => 'Saludo y ofrecer la opinión de valor completa sin costo. No repitas el rango que ya vio.', 'senal' => 'escrito', 'herramienta' => 'Respuesta sugerida'],
            ['titulo' => 'Datos o visita', 'hacer' => 'Metros, recámaras, baños, estado y fotos, o la visita de 30 minutos con dos horarios. Si no da datos: el panorama de valor.', 'senal' => 'contesto', 'herramienta' => 'Panorama de valor'],
            ['titulo' => 'Opinión de valor', 'hacer' => 'Entrégala (📤 Entregar en la valuación) con el artículo de precio incluido.', 'senal' => 'opinion', 'herramienta' => 'Opinión de valor'],
            ['titulo' => 'Presentación y reunión', 'hacer' => 'Presentación Inicial: método, precio correcto, seguimiento, legal y fiscal. Reunión para resolver dudas.', 'senal' => 'presentacion', 'herramienta' => 'Presentación Inicial'],
            ['titulo' => 'Acuerdo', 'hacer' => 'Acuerdo de Representación (90 días) y arranque: expediente, home staging y fotos.', 'senal' => 'acuerdo', 'herramienta' => 'Acuerdo de Representación'],
        ],
        'predio' => [
            ['titulo' => 'Contacto', 'hacer' => 'Lectura breve de su análisis, sin pesos, y la visita de diagnóstico con dos horarios.', 'senal' => 'escrito', 'herramienta' => 'Respuesta sugerida'],
            ['titulo' => 'Visita de diagnóstico', 'hacer' => '30 minutos: frente, colindancias y estado. Llévate boleta predial y copia de escritura; cierra con fecha de entrega.', 'senal' => 'visita', 'herramienta' => 'Agendar visita'],
            ['titulo' => 'Opinión con valor por terreno', 'hacer' => 'Opinión de valor con SEDUVI y valor por terreno, finalizada.', 'senal' => 'opinion', 'herramienta' => 'Opinión de valor'],
            ['titulo' => 'Entrega en persona', 'hacer' => 'Paquete de entrega: lo que permite su predio, casa vs. terreno, 3 rutas y neto en mano.', 'senal' => null, 'herramienta' => 'Paquete de entrega'],
            ['titulo' => 'Acuerdo', 'hacer' => 'Acuerdo de Representación firmado.', 'senal' => 'acuerdo', 'herramienta' => 'Acuerdo de Representación'],
            ['titulo' => 'Constructoras', 'hacer' => 'Ficha técnica sin número exterior a la cartera; ofertas y negociación.', 'senal' => null, 'herramienta' => 'Ficha técnica para constructoras'],
        ],
        'predio_chico' => [
            ['titulo' => 'La verdad, con la buena noticia', 'hacer' => '«Por su tamaño hoy no es perfil de constructora; casas así tienen buen mercado.» Pide metros, recámaras, baños y fotos.', 'senal' => 'escrito', 'herramienta' => 'Respuesta sugerida'],
            ['titulo' => 'Datos o panorama', 'hacer' => 'Con sus datos, la opinión preliminar. Si no los da, el 📄 panorama de valor como gancho.', 'senal' => 'contesto_o_panorama', 'herramienta' => 'Panorama de valor'],
            ['titulo' => 'Opinión preliminar como casa', 'hacer' => 'En rango, marcada preliminar, solo en el PDF (nunca el número en el chat).', 'senal' => 'opinion', 'herramienta' => 'Opinión de valor'],
            ['titulo' => 'Visita para afinar', 'hacer' => '30 minutos con dos horarios. Pregunta por los vecinos: juntos sí pueden interesar a una constructora.', 'senal' => 'visita', 'herramienta' => 'Agendar visita'],
            ['titulo' => 'Presentación y Acuerdo', 'hacer' => 'Igual que quien pide su valuación: Presentación Inicial y Acuerdo de Representación.', 'senal' => 'acuerdo', 'herramienta' => 'Presentación Inicial'],
        ],
        'carta' => [
            ['titulo' => 'Agradecer y proponer visita', 'hacer' => 'De usted: «Gracias por responder a nuestra carta…» y la visita de 30 minutos con dos horarios.', 'senal' => 'escrito', 'herramienta' => 'Ficha para la llamada'],
            ['titulo' => 'Visita', 'hacer' => 'Igual que el predio para constructora; en Prospección pásalo a «Visita».', 'senal' => 'visita', 'herramienta' => 'Prospección de predios'],
            ['titulo' => 'Entrega', 'hacer' => 'Paquete de entrega en persona; en Prospección pásalo a «Entrega».', 'senal' => null, 'herramienta' => 'Paquete de entrega'],
            ['titulo' => 'Acuerdo', 'hacer' => 'Acuerdo de Representación.', 'senal' => 'acuerdo', 'herramienta' => 'Acuerdo de Representación'],
        ],
        'portal' => [
            ['titulo' => 'Respuesta con gancho', 'hacer' => 'El gancho del inmueble y dos horarios libres. Si ya no está disponible: opciones parecidas.', 'senal' => 'escrito', 'herramienta' => 'Respuesta sugerida'],
            ['titulo' => 'Visita', 'hacer' => 'Confírmala el mismo día y acompáñalo.', 'senal' => 'visita', 'herramienta' => 'Agendar visita'],
            ['titulo' => 'Opinión después de la visita', 'hacer' => 'Se le pide sola. Si no le gustó: 👎 «No le gustó este inmueble» con motivo, y sigue buscando.', 'senal' => null, 'herramienta' => 'Opiniones de visitas'],
            ['titulo' => 'Oferta u otras opciones', 'hacer' => 'Carta Oferta (o apartado si es renta); si no, inmuebles que le cuadran.', 'senal' => 'oferta_o_renta', 'herramienta' => 'Oferta desde el Portal'],
        ],
        'comprador' => [
            ['titulo' => 'Calificar', 'hacer' => 'Confirma solo lo que falte: presupuesto, forma de pago (contado, crédito, Infonavit) y para cuándo.', 'senal' => 'contesto', 'herramienta' => 'Respuesta sugerida'],
            ['titulo' => 'Opciones en 72 horas', 'hacer' => '3 a 5 inmuebles que le cuadran y ofrecerle la cartera («¿te aviso de opciones parecidas?»).', 'senal' => 'inmuebles', 'herramienta' => 'Inmuebles que le cuadran'],
            ['titulo' => 'Visitas', 'hacer' => 'Visitas acompañadas; su opinión después de cada una.', 'senal' => 'visita', 'herramienta' => 'Agendar visita'],
            ['titulo' => 'Oferta', 'hacer' => 'Carta Oferta desde el Portal y requisitos de su crédito.', 'senal' => 'oferta', 'herramienta' => 'Oferta desde el Portal'],
            ['titulo' => 'Cierre', 'hacer' => 'Sala de documentos, notaría, escritura y entrega.', 'senal' => 'cerrado', 'herramienta' => 'Expediente de la venta'],
        ],
        'propietario_renta' => [
            ['titulo' => 'Valor primero', 'hacer' => 'Ayuda concreta y ofrecer la propuesta de servicios; sin pedir datos todavía.', 'senal' => 'escrito', 'herramienta' => 'Respuesta sugerida'],
            ['titulo' => 'Propuesta de servicios', 'hacer' => 'Comisión de colocación y administración opcional.', 'senal' => null, 'herramienta' => 'Propuesta de Servicios'],
            ['titulo' => 'Datos y visita', 'hacer' => 'Dirección exacta, fotos y renta estimada.', 'senal' => 'visita', 'herramienta' => 'Agendar visita'],
            ['titulo' => 'Publicación', 'hacer' => 'Ficha, anuncios e inquilinos calificados.', 'senal' => 'publicado', 'herramienta' => 'Propiedades'],
            ['titulo' => 'Contrato', 'hacer' => 'Investigación, garantía (póliza o aval), contrato y entrega con inventario.', 'senal' => 'trato_renta', 'herramienta' => 'Trato de renta'],
        ],
        'arrendatario' => [
            ['titulo' => 'Calificar', 'hacer' => 'Fecha de mudanza, presupuesto y garantía (póliza o aval).', 'senal' => 'contesto', 'herramienta' => 'Respuesta sugerida'],
            ['titulo' => 'Opciones en 72 horas', 'hacer' => '3 a 5 inmuebles disponibles que le cuadran.', 'senal' => 'inmuebles', 'herramienta' => 'Inmuebles que le cuadran'],
            ['titulo' => 'Visita', 'hacer' => 'Visitas acompañadas.', 'senal' => 'visita', 'herramienta' => 'Agendar visita'],
            ['titulo' => 'Apartado e investigación', 'hacer' => 'Apartado, documentos e investigación (nace el trato de renta).', 'senal' => 'trato_renta', 'herramienta' => 'Trato de renta'],
            ['titulo' => 'Contrato y entrega', 'hacer' => 'Garantía, contrato, pagarés si aplica e inventario.', 'senal' => null, 'herramienta' => 'Trato de renta'],
        ],
        'b2b' => [
            ['titulo' => 'Llamada de perfil', 'hacer' => 'Zona, m², zonificación, tipo de proyecto y presupuesto. Lo atiende el broker.', 'senal' => 'contesto', 'herramienta' => 'Llamada'],
            ['titulo' => 'Alta en Constructoras', 'hacer' => 'Darlo de alta con su perfil de búsqueda.', 'senal' => null, 'herramienta' => 'Constructoras'],
            ['titulo' => 'Fichas que encajen', 'hacer' => 'Fichas técnicas de predios que encajen: nunca el análisis interno ni el número exterior.', 'senal' => null, 'herramienta' => 'Ficha técnica para constructoras'],
        ],
        'broker' => [
            ['titulo' => 'Cortesía y al broker', 'hacer' => 'Respuesta breve y pasarlo al broker, que decide si se comparte la operación.', 'senal' => 'escrito', 'herramienta' => 'Respuesta sugerida'],
        ],
        'contacto' => [
            ['titulo' => 'Entender qué necesita', 'hacer' => 'Una pregunta para saber si quiere vender, rentar, comprar, un predio o una herencia.', 'senal' => 'contesto', 'herramienta' => 'Respuesta sugerida'],
            ['titulo' => 'Llevarlo a su caso', 'hacer' => 'Corrige «Qué quiere» del lead: desde ahí sigue el camino de ese caso.', 'senal' => null, 'herramienta' => 'Editar lead'],
        ],
    ];

    public static function caso(FormSubmission $l): string
    {
        return ProtocoloLeads::caso($l);
    }

    public static function camino(FormSubmission $l): string
    {
        return self::CASO_A_CAMINO[self::caso($l)] ?? 'contacto';
    }

    /** Los pasos del camino de este lead (herencia: los de RutaHerencia, con su rama). */
    public static function pasosDe(FormSubmission $l): array
    {
        if (self::camino($l) === 'herencia') {
            return array_values(array_map(fn ($p) => ['titulo' => $p['titulo'], 'hacer' => $p['objetivo'], 'senal' => 'ruta', 'herramienta' => 'Ruta de la herencia'], RutaHerencia::pasosPara($l)));
        }

        $pasos = self::CAMINOS[self::camino($l)];
        // Vive fuera de la CDMX y su zona (2026-12-21, lead 386: vive en Guadalajara y el camino le pedía una visita de 30 min
        // con la boleta en la mano, mientras su resumen le promete «si estás lejos, por videollamada con unas fotos»)
        if (self::viveLejos($l)) {
            foreach ($pasos as &$p) {
                if (($p['senal'] ?? null) === 'visita') {
                    $p['titulo'] = 'Revisión por videollamada';
                    $p['hacer'] = 'Vive en ' . UbicacionLead::viveEn($l) . ': videollamada de 20 minutos con fotos del frente, la fachada y la boleta predial. El predio lo visitamos nosotros por fuera, sin él. Cierra con fecha de entrega.';
                    $p['senal'] = 'visita_o_video';
                    $p['herramienta'] = 'Llamadas y videollamadas';
                } else {
                    $p['hacer'] = str_replace(['la visita de diagnóstico con dos horarios', 'la visita de 30 minutos con dos horarios'], 'la revisión por videollamada con dos horarios', $p['hacer']);
                    if ($p['titulo'] === 'Entrega en persona') {
                        $p['titulo'] = 'Entrega por videollamada';
                    }
                }
            }
            unset($p);
        }

        return $pasos;
    }

    /** Vive fuera de la CDMX y del Estado de México (por lo que se anotó o por su lada). */
    public static function viveLejos(FormSubmission $l): bool
    {
        $v = UbicacionLead::viveEn($l);

        return $v !== null && ! in_array($v, ['CDMX', 'Estado de México'], true);
    }

    /**
     * Estado del camino: pasos con `hecho` (señal o marca), `por` (cómo se marcó) y el índice del actual (0-based;
     * = count si ya terminó).
     *
     * @return array{caso:string, nombre:string, pasos:array, actual:int, total:int, terminado:bool, nunca:array, broker:array}
     */
    public static function estado(FormSubmission $l): array
    {
        $caso = self::caso($l);
        $c = ProtocoloLeads::CASOS[$caso] ?? ProtocoloLeads::CASOS['contacto'];
        $pasos = self::pasosDe($l);
        $marcas = (array) (($l->payload ?? [])['camino_hechos'][self::camino($l)] ?? []);
        $s = self::camino($l) === 'herencia' ? [] : self::senales($l);
        $pasoRuta = self::camino($l) === 'herencia' ? RutaHerencia::paso($l) : null;

        $ultimo = -1;
        foreach ($pasos as $i => &$p) {
            $porSenal = $pasoRuta !== null ? $i + 1 < $pasoRuta : (bool) ($p['senal'] && ($s[$p['senal']] ?? false));
            $porMarca = isset($marcas[$i + 1]);
            $p['hecho'] = $porSenal || $porMarca;
            $p['por'] = $porSenal ? 'solo' : ($porMarca ? 'marca' : null);
            $p['marca'] = $marcas[$i + 1] ?? null;
            if ($p['hecho']) {
                $ultimo = $i;
            }
        }
        unset($p);
        foreach ($pasos as $i => &$p) {
            if ($i < $ultimo && ! $p['hecho']) {
                $p['hecho'] = true;
                $p['por'] = 'despues';
            }
        }
        unset($p);
        $actual = $ultimo + 1;

        return ['caso' => $caso, 'nombre' => $c['nombre'], 'pasos' => $pasos, 'actual' => $actual, 'total' => count($pasos),
            'terminado' => $actual >= count($pasos), 'nunca' => $c['nunca'], 'broker' => $c['broker']];
    }

    /** Línea corta para la app y listas: «Paso 2 de 5 · Datos o visita». */
    public static function corto(FormSubmission $l): string
    {
        $e = self::estado($l);

        return $e['terminado'] ? 'Camino completo' : 'Paso ' . ($e['actual'] + 1) . ' de ' . $e['total'] . ' · ' . $e['pasos'][$e['actual']]['titulo'];
    }

    /** «✓ Hecho» / deshacer de un paso (1-based). Herencia no se marca aquí: se marca en su ruta. */
    public static function marcar(FormSubmission $l, int $paso, bool $hecho, ?User $user = null): bool
    {
        $camino = self::camino($l);
        if ($camino === 'herencia' || $paso < 1 || $paso > count(self::CAMINOS[$camino] ?? [])) {
            return false;
        }
        $p = $l->payload ?? [];
        if ($hecho) {
            $p['camino_hechos'][$camino][$paso] = ['at' => now()->toDateTimeString(), 'por' => $user?->name];
        } else {
            unset($p['camino_hechos'][$camino][$paso]);
        }
        $l->payload = $p;
        $l->save();
        if ($hecho) {
            Interaction::create(['form_submission_id' => $l->id, 'client_id' => $l->client_id, 'user_id' => $user?->id,
                'type' => 'note', 'description' => '🧭 Paso hecho: ' . self::CAMINOS[$camino][$paso - 1]['titulo']]);
        }

        return true;
    }

    /**
     * Lo que el CRM ya sabe de este lead (y de su cliente, si se convirtió). Cada consulta va en rescue(): un esquema
     * sin alguna tabla (pruebas, instalaciones viejas) solo deja esa señal en falso.
     *
     * @return array<string, bool>
     */
    public static function senales(FormSubmission $l): array
    {
        $r = fn (callable $f) => (bool) rescue($f, false, false);
        $cid = $l->client_id;
        $int = fn () => Interaction::where(fn ($q) => $q->where('form_submission_id', $l->id)->when($cid, fn ($q) => $q->orWhere('client_id', $cid)));

        $s = [];
        $s['contesto'] = $l->responded_at !== null || $r(fn () => Interaction::where('form_submission_id', $l->id)->where('outcome', 'contesto')->exists());
        $s['escrito'] = $s['contesto'] || ! in_array($l->status, ['new', null], true)
            || $r(fn () => Interaction::where('form_submission_id', $l->id)->whereIn('outcome', ['whatsapp_enviado', 'llamada_sin_respuesta'])->exists());
        $s['panorama'] = $r(fn () => Interaction::where('form_submission_id', $l->id)->where('description', 'like', '👀 Abrió su panorama%')->exists());
        $s['contesto_o_panorama'] = $s['contesto'] || $s['panorama'];
        $s['visita'] = $r(fn () => $int()->where('type', 'visit')->exists());
        $s['visita_o_video'] = $s['visita'] || $r(fn () => $int()->where('type', 'llamada')->exists());
        $s['inmuebles'] = $r(fn () => \App\Models\PropertySendRecipient::where(fn ($q) => $q->where('form_submission_id', $l->id)->when($cid, fn ($q) => $q->orWhere('client_id', $cid)))->exists());

        $doc = fn (array $cats) => $cid && $r(fn () => Document::where('client_id', $cid)->where(fn ($q) => collect($cats)->each(fn ($c) => $q->orWhere('category', 'like', $c))) ->exists());
        $props = fn () => \App\Models\Property::where('client_id', $cid)->pluck('id');
        $s['opinion'] = $doc(['opinion_valor']) || ($cid && $r(fn () => \App\Models\PropertyValuation::whereIn('property_id', $props())->whereNotNull('delivered_at')->exists()));
        $s['presentacion'] = $doc(['presentation%', 'presentacion%']) || ($cid && $r(fn () => \App\Models\PresentationSend::whereIn('captacion_id', \App\Models\Captacion::where('client_id', $cid)->pluck('id'))->exists()));
        $s['acuerdo'] = $doc(['contrato_exclusiva%']);
        $s['oferta'] = $cid && $r(fn () => \App\Models\PurchaseOffer::where('client_id', $cid)->exists());
        $s['trato_renta'] = $cid && $r(fn () => \App\Models\RentalProcess::where('tenant_client_id', $cid)->orWhere('owner_client_id', $cid)->exists());
        $s['oferta_o_renta'] = $s['oferta'] || $s['trato_renta'];
        $s['publicado'] = $cid && $r(fn () => \App\Models\Property::where('client_id', $cid)->whereIn('status', ['available', 'reserved', 'sold', 'rented'])->exists());
        $s['cerrado'] = $l->status === 'won' && $r(fn () => \App\Models\Operation::where(fn ($q) => $q->where('form_submission_id', $l->id)->when($cid, fn ($q) => $q->orWhere('client_id', $cid)))->where('status', 'completed')->exists());

        return $s;
    }

    /** Para el Manual de procedimientos: el paso a paso de un caso en markdown. */
    public static function manualDe(string $caso): string
    {
        $camino = self::CASO_A_CAMINO[$caso] ?? 'contacto';
        if ($camino === 'herencia') {
            $md = '';
            foreach (RutaHerencia::PASOS as $n => $p) {
                $md .= "{$n}. **{$p['titulo']}:** {$p['objetivo']}\n";
            }
            $md .= "\nSi quieren conservarla o solo resolver la sucesión, los pasos 4 y 5 cambian:\n";
            foreach (RutaHerencia::PASOS_REGULARIZACION as $n => $p) {
                $md .= "{$n}. **{$p['titulo']}:** {$p['objetivo']}\n";
            }

            return $md;
        }
        $md = '';
        foreach (self::CAMINOS[$camino] as $i => $p) {
            $md .= ($i + 1) . ". **{$p['titulo']}:** {$p['hacer']} _(Herramienta: {$p['herramienta']}.)_\n";
        }

        return $md;
    }
}
