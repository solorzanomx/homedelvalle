<?php

namespace App\Support;

use App\Models\Operation;
use App\Models\TramitePaso;
use Illuminate\Support\Carbon;

/**
 * 🗺 Ruta a la escritura (2026-12-31, docs/funcionalidades/ruta-a-la-escritura.md): todo lo que tiene que pasar en una
 * compraventa entre la oferta aceptada y la firma en la notaría, por frente, con responsable, fecha y estado.
 *
 *  - Los pasos salen de PLANTILLAS según la forma de pago de la oferta (Infonavit, bancario, contado). Nada se escribe
 *    al abrir la ficha: en `tramite_pasos` solo queda lo que hace una persona (hecho, fecha a mano, nota).
 *  - Fecha de cada paso: a mano, o calculada desde la firma (`expected_close_date`, «firma − N días») o desde la oferta
 *    aceptada («oferta + N días»). Si cambia la firma, lo calculado se recalcula solo.
 *  - Hecho: a mano o por señal del CRM (los mismos renglones de «Para escriturar te falta», VentaPendientes; la promesa
 *    generada o firmada; la etapa de entrega o cierre).
 *  - Estado: hecho · no cumplió (pasó el «quedó para…» de RutaSeguimiento) · atrasado (pasó su fecha) · en riesgo (≤ 3 días hábiles) · esperando a un tercero (es el paso actual
 *    de su frente y lo tiene el valuador, la notaría, Infonavit o el banco) · por empezar.
 *  - Los plazos son PROPUESTAS para arrancar (Alejandro los ajusta con la notaría y el valuador).
 */
class RutaEscritura
{
    public const RIESGO_DIAS_HABILES = 3;

    public const RESPONSABLES = [
        'nosotros' => 'Nosotros', 'vendedores' => 'Vendedores', 'compradores' => 'Compradores', 'partes' => 'Las partes',
        'valuador' => 'Valuador', 'notaria' => 'Notaría', 'infonavit' => 'Infonavit', 'banco' => 'Banco',
    ];

    /** Responsables que no somos nosotros ni las partes: se les persigue. */
    public const TERCEROS = ['valuador', 'notaria', 'infonavit', 'banco'];

    public const ESTADOS = [
        'hecho' => 'Hecho', 'incumplido' => 'No cumplió lo que quedó', 'atrasado' => 'Atrasado', 'riesgo' => 'En riesgo', 'esperando' => 'Esperando a un tercero', 'por_empezar' => 'Por empezar',
    ];

    /**
     * Frentes de cada tipo. Paso: [clave, título, responsable, [ancla 'firma'|'oferta', días], señal|null, ayuda].
     * Ancla firma: días ANTES de la firma; ancla oferta: días DESPUÉS de aceptarla.
     */
    private const PROMESA = ['clave' => 'promesa', 'titulo' => 'Promesa', 'sub' => 'Contrato privado', 'critico' => false, 'pasos' => [
        ['p_armar', 'Armar la promesa', 'nosotros', ['oferta', 7], 'promesa_generada', 'En Contratos → Armar promesa; se marca sola al generarla.'],
        ['p_revision', 'Revisión legal de la promesa', 'nosotros', ['oferta', 14], null, 'Word para revisión legal a la abogada.'],
        ['p_firma', 'Firma de la promesa y pago a la firma', 'partes', ['oferta', 21], 'promesa_firmada', 'Se marca sola al marcar el contrato como firmado.'],
    ]];

    private const NOTARIA = ['clave' => 'notaria', 'titulo' => 'Notaría', 'sub' => 'Escritura', 'critico' => true, 'pasos' => [
        ['n_expediente', 'Entregar el expediente a la notaría', 'nosotros', ['firma', 47], null, 'Papeles de vendedores, compradores e inmueble.'],
        ['n_analisis', 'Análisis de la notaría y lista de pendientes', 'notaria', ['firma', 37], null, 'Lo que la notaría pide corregir o completar.'],
        ['n_gravamenes', 'Certificado de libertad de gravámenes', 'notaria', ['firma', 23], 'vp:Libertad de gravámenes', 'Se marca solo al subirlo.'],
        ['n_calculo', 'Cálculo de impuestos y gastos', 'notaria', ['firma', 10], 'vp:Cálculo de impuestos y gastos', 'Se marca solo al subirlo.'],
        ['n_firma', 'Firma de la escritura', 'partes', ['firma', 0], 'escriturada', 'Se marca sola al pasar a Entrega o Cierre.'],
    ]];

    private const VENDEDORES = ['clave' => 'vendedores', 'titulo' => 'Vendedores', 'sub' => 'Papeles y adeudos', 'critico' => false, 'pasos' => [
        ['v_papeles', 'Papeles del vendedor completos', 'vendedores', ['firma', 40], 'vp:Papeles del vendedor', 'Identificación, CURP, constancia fiscal, domicilio y estado de cuenta en México.'],
        ['v_escritura', 'Escritura del inmueble', 'vendedores', ['firma', 40], 'vp:Escritura', 'Se marca sola al subirla.'],
        ['v_adeudos', 'Predial, agua y mantenimiento al corriente', 'vendedores', ['firma', 30], 'vp:Predial al corriente|Agua al corriente|No adeudo de mantenimiento', 'Se marca sola al subir las tres constancias.'],
    ]];

    private const COMPRADORES = ['clave' => 'compradores', 'titulo' => 'Compradores', 'sub' => 'Su expediente', 'critico' => false, 'pasos' => [
        ['c_expediente', 'Expediente de los compradores para el crédito', 'compradores', ['firma', 40], null, 'Identificaciones, actas y lo que pida quien da el crédito.'],
    ]];

    public const PLANTILLAS = [
        'infonavit' => [
            self::PROMESA,
            ['clave' => 'credito', 'titulo' => 'Infonavit y avalúo', 'sub' => 'Valuador · compradores', 'critico' => true, 'pasos' => [
                ['i_avaluo_pedido', 'Pedir el avalúo a una unidad de valuación de Infonavit', 'compradores', ['firma', 50], null, 'Anota en la nota quién es el valuador y su teléfono.'],
                ['i_visita', 'Visita del valuador al inmueble', 'valuador', ['firma', 38], null, 'Necesita acceso: avisar a los vendedores o a quien tenga las llaves.'],
                ['i_avaluo', 'Avalúo con Dictamen Técnico de Calidad', 'valuador', ['firma', 30], 'vp:Avalúo', 'Se marca solo al subir el avalúo.'],
                ['i_constancia', 'Inscribir el crédito y recibir la constancia', 'compradores', ['firma', 23], null, 'La constancia dura 5 semanas: no debe vencer antes de la firma.'],
                ['i_condiciones', 'Condiciones definitivas y aviso de retención del patrón', 'compradores', ['firma', 9], null, 'Último paso de Infonavit antes de agendar la firma.'],
            ]],
            self::NOTARIA, self::VENDEDORES, self::COMPRADORES,
        ],
        'bancario' => [
            self::PROMESA,
            ['clave' => 'credito', 'titulo' => 'Crédito bancario', 'sub' => 'Banco · valuador', 'critico' => true, 'pasos' => [
                ['b_preautorizacion', 'Carta de preautorización del banco', 'compradores', ['oferta', 0], 'vp:Crédito del comprador autorizado', 'Se marca sola al subirla.'],
                ['b_avaluo', 'Avalúo del banco', 'valuador', ['firma', 30], 'vp:Avalúo', 'Se marca solo al subirlo.'],
                ['b_autorizacion', 'Autorización formal del crédito', 'banco', ['firma', 20], null, 'Con el avalúo y el expediente completos.'],
                ['b_instruccion', 'Carta de instrucción del banco a la notaría', 'banco', ['firma', 10], null, 'Sin ella la notaría no agenda la firma.'],
            ]],
            self::NOTARIA, self::VENDEDORES, self::COMPRADORES,
        ],
        'contado' => [
            self::PROMESA,
            ['clave' => 'credito', 'titulo' => 'Pago de contado', 'sub' => 'Compradores', 'critico' => true, 'pasos' => [
                ['k_fondos', 'Comprobar el origen y la disponibilidad de los fondos', 'compradores', ['firma', 15], null, 'Estado de cuenta o constancia del banco.'],
            ]],
            self::NOTARIA, self::VENDEDORES,
        ],
    ];

    /**
     * Pasos que se agregan según el caso (2026-12-31): [condición (CondicionesClausula, «a,b» = todas), frente, paso].
     * Dentro de cada frente los pasos se ordenan por fecha (la firma de la escritura siempre al final).
     */
    public const EXTRAS = [
        ['credito_conyugal', 'compradores', ['c_conyugal', 'Documentos del cónyuge para el crédito conyugal', 'compradores', ['firma', 40], null, 'Acta de matrimonio, identificación, CURP, constancia fiscal y autorización de consulta al buró del cónyuge.']],
        ['credito_conyugal', 'notaria', ['n_titulares', 'Confirmar a nombre de quién queda la escritura', 'notaria', ['firma', 30], null, 'Con crédito conyugal suele quedar a nombre de los dos: confírmalo con la notaría.']],
        ['apoderado', 'vendedores', ['v_poder', 'Poder del apoderado revisado por la notaría', 'notaria', ['firma', 37], null, 'Copia certificada reciente que permita vender este inmueble.']],
        ['vendedor_conyuge', 'vendedores', ['v_conyuge', 'Consentimiento del cónyuge del vendedor', 'vendedores', ['firma', 30], null, 'Su identificación y su firma en la escritura (sociedad conyugal).']],
        ['vendedor_extranjero', 'vendedores', ['v_cuenta_mx', 'Cuenta bancaria en México a nombre del vendedor', 'vendedores', ['firma', 20], null, 'Infonavit y los bancos solo pagan a una cuenta mexicana; estado de cuenta de no más de 2 meses.']],
        ['varios_vendedores,credito_infonavit', 'vendedores', ['v_reparto', 'A qué cuenta deposita Infonavit y cómo se reparte entre los dueños', 'vendedores', ['firma', 20], null, 'Infonavit deposita a una cuenta: confírmalo con la notaría y déjalo por escrito entre los dueños.']],
        ['hipoteca', 'vendedores', ['v_hipoteca', 'Carta de instrucción y saldo de la hipoteca del vendedor', 'vendedores', ['firma', 25], null, 'Del banco acreedor, para liquidarla y cancelarla con el precio en la firma.']],
        ['sucesion', 'vendedores', ['v_sucesion', 'Adjudicación de la herencia inscrita en el Registro Público', 'vendedores', ['firma', 45], null, 'Sin la adjudicación inscrita la notaría no puede escriturar la venta.']],
        ['jornada_notarial', 'notaria', ['n_jornada', 'Boletas y fecha de la Jornada Notarial', 'notaria', ['firma', 20], null, 'La fecha de firma la asigna la notaría: ponla en Editar → fecha de cierre cuando la tengas.']],
    ];

    /** Frentes de ESTA venta: la plantilla de su forma de pago más los pasos de su caso. */
    public static function plantilla(Operation $op): array
    {
        $frentes = self::PLANTILLAS[self::tipo($op)];
        foreach (self::EXTRAS as [$cond, $frente, $paso]) {
            if (! \App\Support\Contratos\CondicionesClausula::aplica($cond, $op)) {
                continue;
            }
            foreach ($frentes as &$f) {
                if ($f['clave'] === $frente) {
                    $f['pasos'][] = $paso;
                }
            }
            unset($f);
        }

        return $frentes;
    }

    public static function aplica(Operation $op): bool
    {
        return $op->type === 'venta' && $op->status !== 'cancelled' && (bool) self::oferta($op);
    }

    public static function oferta(Operation $op): ?\App\Models\PurchaseOffer
    {
        return \App\Support\Contratos\FuenteVenta::oferta($op);
    }

    public static function tipo(Operation $op): string
    {
        if (\App\Support\Contratos\CondicionesClausula::aplica('credito_infonavit', $op)) {
            return 'infonavit';
        }
        $forma = (string) self::oferta($op)?->forma_pago;

        return $forma !== '' && preg_match(VentaPendientes::CREDITO, $forma) ? 'bancario' : 'contado';
    }

    /** La ruta completa de la venta, lista para pintar. */
    public static function para(Operation $op, ?Carbon $hoy = null): array
    {
        $hoy = ($hoy ?? today())->copy()->startOfDay();
        $tipo = self::tipo($op);
        $oferta = self::oferta($op);
        $inicio = ($oferta?->aceptada_at ?? $oferta?->firmada_at ?? $oferta?->offered_at ?? $op->created_at)?->copy()->startOfDay();
        $firma = $op->expected_close_date?->copy()->startOfDay();
        $guardado = TramitePaso::where('operation_id', $op->id)->get()->keyBy('clave');
        $senales = self::senales($op);
        $bitacora = \App\Models\TramiteBitacora::where('operation_id', $op->id)->with('user:id,name')->latest()->latest('id')->get()->groupBy('clave');

        $frentes = [];
        foreach (self::plantilla($op) as $f) {
            $pasos = [];
            foreach ($f['pasos'] as $orden => [$clave, $titulo, $resp, [$ancla, $dias], $senal, $ayuda]) {
                $g = $guardado[$clave] ?? null;
                $calculada = $ancla === 'firma' ? $firma?->copy()->subDays($dias) : $inicio?->copy()->addDays($dias);
                $fecha = $g?->fecha?->copy()->startOfDay() ?? $calculada;
                $auto = $senal ? ($senales[$senal] ?? false) : false;
                $pasos[] = [
                    'clave' => $clave, 'titulo' => $titulo, 'responsable' => $resp, 'responsable_label' => self::RESPONSABLES[$resp],
                    'fecha' => $fecha, 'fecha_manual' => (bool) $g?->fecha, 'hecho' => (bool) $g?->hecho_at || $auto, 'hecho_auto' => $auto && ! $g?->hecho_at,
                    'hecho_at' => $g?->hecho_at, 'nota' => $g?->nota, 'ayuda' => $ayuda,
                    'compromiso_fecha' => null, 'compromiso_texto' => $g?->compromiso_texto, '_compromiso' => $g?->compromiso_fecha,
                    'bitacora' => $bitacora[$clave] ?? collect(), '_orden' => $orden, '_firma' => $clave === 'n_firma',
                ];
            }
            // Por fecha (sin fecha al final, la firma de la escritura siempre al último; empates en el orden de la plantilla)
            usort($pasos, fn ($a, $b) => [$a['_firma'], $a['fecha'] === null, $a['fecha']?->timestamp ?? 0, $a['_orden']]
                <=> [$b['_firma'], $b['fecha'] === null, $b['fecha']?->timestamp ?? 0, $b['_orden']]);
            $actualVisto = false;
            foreach ($pasos as &$p) {
                $p['actual'] = ! $p['hecho'] && ! $actualVisto;
                $actualVisto = $actualVisto || $p['actual'];
                $p['compromiso_fecha'] = $p['hecho'] ? null : $p['_compromiso'];
                $p['estado'] = self::estado($p['hecho'], $p['fecha'], $p['responsable'], $p['actual'], $hoy, $p['compromiso_fecha']);
                unset($p['_compromiso'], $p['_orden'], $p['_firma']);
            }
            unset($p);
            $frentes[] = ['clave' => $f['clave'], 'titulo' => $f['titulo'], 'sub' => $f['sub'], 'critico' => $f['critico'], 'pasos' => $pasos];
        }

        return ['tipo' => $tipo, 'inicio' => $inicio, 'firma' => $firma, 'hoy' => $hoy, 'frentes' => $frentes, 'resumen' => self::resumen($frentes, $firma, $hoy)];
    }

    public static function estado(bool $hecho, ?Carbon $fecha, string $resp, bool $actual, Carbon $hoy, ?Carbon $compromiso = null): string
    {
        if ($hecho) {
            return 'hecho';
        }
        if ($compromiso && $compromiso->copy()->startOfDay()->lt($hoy)) {
            return 'incumplido';   // quedó para un día que ya pasó y no llegó
        }
        if ($compromiso) {
            return 'esperando';   // hay fecha prometida y todavía no se vence
        }
        if ($fecha && $fecha->lt($hoy)) {
            return 'atrasado';
        }
        if ($fecha && self::diasHabiles($hoy, $fecha) <= self::RIESGO_DIAS_HABILES) {
            return 'riesgo';
        }

        return $actual && in_array($resp, self::TERCEROS, true) ? 'esperando' : 'por_empezar';
    }

    /** Días hábiles (lunes a viernes) de $desde a $hasta, sin contar $desde. */
    public static function diasHabiles(Carbon $desde, Carbon $hasta): int
    {
        if ($hasta->lte($desde)) {
            return 0;
        }
        $n = 0;
        for ($d = $desde->copy()->addDay(); $d->lte($hasta); $d->addDay()) {
            if (! $d->isWeekend()) {
                $n++;
            }
        }

        return $n;
    }

    /**
     * Holgura = días entre el último paso pendiente del camino crítico (antes de la firma) y la firma. Si un paso
     * crítico ya está atrasado, la firma se correría esos días.
     */
    private static function resumen(array $frentes, ?Carbon $firma, Carbon $hoy): array
    {
        $todos = collect($frentes)->flatMap(fn ($f) => collect($f['pasos'])->map(fn ($p) => $p + ['frente' => $f['titulo'], 'critico' => $f['critico']]));
        $pend = $todos->where('hecho', false);
        $criticos = $pend->where('critico', true)->reject(fn ($p) => $p['clave'] === 'n_firma')->filter(fn ($p) => $p['fecha']);
        $atrasoCritico = (int) $criticos->filter(fn ($p) => $p['fecha']->lt($hoy))->map(fn ($p) => $p['fecha']->diffInDays($hoy))->max();
        $ultimo = $criticos->max(fn ($p) => $p['fecha']->timestamp);

        return [
            'total' => $todos->count(),
            'hechos' => $todos->where('hecho', true)->count(),
            'holgura' => $firma && $ultimo ? (int) Carbon::createFromTimestamp($ultimo)->startOfDay()->diffInDays($firma, false) : null,
            'corre_firma' => $atrasoCritico,
            'riesgo' => $pend->where('estado', 'riesgo')->values()->all(),
            'atrasados' => $pend->where('estado', 'atrasado')->values()->all(),
            'incumplidos' => $pend->where('estado', 'incumplido')->values()->all(),
            'esperando' => $pend->where('estado', 'esperando')->pluck('responsable_label')->unique()->values()->all(),
            'sin_firma' => ! $firma,
        ];
    }

    /** Señales del CRM que dan un paso por hecho. */
    public static function senales(Operation $op): array
    {
        $s = [];
        foreach (VentaPendientes::para($op) as $g) {
            foreach ($g['items'] as $it) {
                $s['vp:' . $it['label']] = (bool) $it['ok'];
            }
        }
        // Varios renglones en una señal («A|B|C»): hechos todos los que existen en esta venta
        foreach (self::PLANTILLAS as $plantilla) {
            foreach ($plantilla as $f) {
                foreach ($f['pasos'] as $p) {
                    if ($p[4] && str_contains($p[4], '|') && ! isset($s[$p[4]])) {
                        $existen = array_filter(explode('|', substr($p[4], 3)), fn ($l) => isset($s['vp:' . $l]));
                        $s[$p[4]] = $existen !== [] && collect($existen)->every(fn ($l) => $s['vp:' . $l]);
                    }
                }
            }
        }
        $contratos = $op->contracts()->where('type', 'sale')->get();
        $s['promesa_generada'] = $contratos->isNotEmpty();
        $s['promesa_firmada'] = $contratos->contains(fn ($c) => $c->is_signed);
        $s['escriturada'] = in_array($op->stage, ['entrega', 'cierre'], true) || $op->status === 'completed';

        return $s;
    }

    /**
     * ⏳ Vencimientos con fecha propia (2026-12-31, solo se muestran: no avisan solos): constancia de crédito de Infonavit
     * (5 semanas desde que se recibió), estado de cuenta del vendedor (2 meses; se cuenta desde que se subió, si es más
     * viejo vence antes) y avalúo (6 meses). Estado: vencido · antes_firma (vence antes de la firma) · pronto (≤ 14 días) · ok.
     */
    public static function vencimientos(Operation $op, array $ruta): array
    {
        $hoy = $ruta['hoy'];
        $firma = $ruta['firma'];
        $pasos = collect($ruta['frentes'])->flatMap(fn ($f) => $f['pasos'])->keyBy('clave');
        // documentos() trae columnas recortadas: aquí hace falta la fecha en que se subió cada uno
        $ids = VentaPendientes::documentos($op)->whereIn('category', ['estado_cuenta', 'avaluo_notarial'])->pluck('id');
        $docs = \App\Models\Document::whereIn('id', $ids)->where('status', '!=', 'rejected')->get(['id', 'category', 'client_id', 'operation_id', 'created_at']);
        $vend = PartesOperacion::vendedores($op)->pluck('id')->all();
        $items = [];
        if (($c = $pasos['i_constancia'] ?? null) && $c['hecho']) {
            $desde = ($c['hecho_at'] ?? $hoy)->copy()->startOfDay();
            $items[] = ['que' => 'Constancia de crédito de Infonavit', 'vence' => $desde->copy()->addWeeks(5), 'nota' => 'dura 5 semanas desde que se recibió'];
        }
        if ($ec = $docs->where('category', 'estado_cuenta')->filter(fn ($d) => in_array($d->client_id, $vend, true) || $d->operation_id === $op->id)->sortByDesc('created_at')->first()) {
            $items[] = ['que' => 'Estado de cuenta del vendedor', 'vence' => $ec->created_at->copy()->startOfDay()->addMonths(2), 'nota' => 'no más de 2 meses (contado desde que se subió)'];
        }
        if ($av = $docs->whereIn('category', ['avaluo_notarial'])->sortByDesc('created_at')->first()) {
            $items[] = ['que' => 'Avalúo', 'vence' => $av->created_at->copy()->startOfDay()->addMonths(6), 'nota' => 'vigencia de 6 meses'];
        }
        foreach ($items as &$i) {
            $i['estado'] = match (true) {
                $i['vence']->lt($hoy) => 'vencido',
                $firma && $i['vence']->lt($firma) => 'antes_firma',
                $hoy->diffInDays($i['vence']) <= 14 => 'pronto',
                default => 'ok',
            };
        }

        return $items;
    }

    /** Título y responsable de un paso de la plantilla de esta venta (o null). */
    public static function paso(Operation $op, string $clave): ?array
    {
        foreach (self::plantilla($op) as $f) {
            foreach ($f['pasos'] as [$c, $titulo, $resp]) {
                if ($c === $clave) {
                    return ['titulo' => $titulo, 'responsable' => $resp, 'responsable_label' => self::RESPONSABLES[$resp], 'frente' => $f['titulo']];
                }
            }
        }

        return null;
    }

    /** ¿Existe esa clave en la plantilla de esta venta? (las rutas solo aceptan claves de su plantilla) */
    public static function claveValida(Operation $op, string $clave): bool
    {
        return collect(self::plantilla($op))->flatMap(fn ($f) => array_column($f['pasos'], 0))->contains($clave);
    }
}
