<?php

namespace App\Support;

use App\Models\FormSubmission;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Embudo por canal hasta la comisión (2026-12-09, docs/funcionalidades/embudo-canales.md).
 * Pregunta de Alejandro: ¿qué canal trae DINERO, no solo leads?
 *
 * Cohorte: los leads que LLEGARON en el periodo; sus resultados se cuentan hasta hoy, ocurran cuando ocurran.
 * Una persona cuenta una sola vez: se agrupa por cliente (client_id) o por lead; manda su PRIMER lead del periodo
 * (su canal). Etapas:
 *   1. Contestó — responded_at o ya es cliente.
 *   2. Cita — visita o reunión registrada (Interaction visit/valuation, del lead o del cliente). Quien llegó a una
 *      etapa posterior cuenta como que tuvo cita.
 *   3. Opinión de valor entregada — property_valuations `delivered` de un inmueble suyo (el «diagnóstico»). Solo
 *      dueños; NO se infiere de etapas posteriores: si se entregó fuera del CRM no cuenta (y se nota).
 *   4. Exclusiva firmada — dueño: Acuerdo firmado (captaciones.etapa4_completed_at), captación en etapa exclusiva u
 *      operación de venta/renta suya o trato de renta como propietario (2026-12-23: antes iba revuelta en «Trato»).
 *   5. Trato — exclusiva (dueños) u oferta / comprador ligado / inquilino de un trato de renta.
 *   6. Cerrado — operación (venta/renta) cerrada o completada, o trato de renta entregado/activo/cerrado.
 *   5. Comisión — commission_amount de las operaciones cerradas DEL DUEÑO (o ligadas al lead); los tratos de renta
 *      sin operación cuentan su comisión. El lado comprador cuenta el cierre pero no suma comisión (no duplicar).
 */
class EmbudoCanales
{
    public const CANALES = [
        'cartas' => 'Cartas al propietario',
        'vende_desarrolladora' => 'Vende a desarrolladora',
        'analiza_predio' => 'Analiza tu predio',
        'blog' => 'Blog',
        'calculadora_valor' => 'Calculadora de valor',
        'portales' => 'Portales (Inmuebles24, EasyBroker…)',
        'ficha_sitio' => 'Ficha de un inmueble (sitio)',
        'redes' => 'Redes sociales',
        'sitio' => 'Otros formularios del sitio',
        'manual' => 'Alta manual / WhatsApp directo',
    ];

    public const ETAPAS = ['leads' => 'Leads', 'contesto' => 'Contestaron', 'cita' => 'Cita', 'opinion' => 'Opinión de valor entregada',
        'exclusiva' => 'Exclusiva firmada', 'trato' => 'Trato', 'cierre' => 'Cerrados'];

    private const CERRADA = ['cierre', 'entrega', 'activo', 'renovacion', 'cerrado'];

    public static function canal(FormSubmission $l): string
    {
        $p = $l->payload ?? [];
        $origen = (string) ($p['origen'] ?? '');

        return match (true) {
            str_starts_with((string) $l->utm_campaign, 'redes-') || in_array(strtolower((string) $l->utm_source), ['facebook', 'instagram', 'fb', 'ig'], true) => 'redes',
            str_contains($origen, 'Carta') => 'cartas',
            in_array($l->form_type, ['inmuebles24', 'easybroker'], true) => 'portales',
            $l->form_type === 'interes_inmueble' => 'ficha_sitio',
            $l->source_page === '/vende-a-desarrolladora' || $origen === 'Vende a desarrolladora' || $l->lead_tag === 'LEAD_PREDIO' => 'vende_desarrolladora',
            (bool) $l->landing_post_id || str_starts_with((string) $l->source_page, '/blog') || str_starts_with($origen, 'blog_') => 'blog',
            $l->lead_tag === 'LEAD_ANALIZA_PREDIO' => 'analiza_predio',
            $origen === 'calculadora_valor' => 'calculadora_valor',
            ! empty($p['alta_manual']) || ! empty($p['alta_desde']) || $l->lead_tag === 'LEAD_BROKER' => 'manual',
            default => 'sitio',
        };
    }

    /**
     * Tres negocios distintos, tres embudos (2026-12-23, Alejandro: «está contemplando tanto las citas de depas en venta o
     * renta… y los que preguntan por vender sus inmuebles… y los que necesitan soluciones legales»). Antes el comprador que
     * visitaba un depa contaba como «Cita» de un dueño y el embudo marcaba «0 % pasa» a la opinión de valor, que solo existe
     * para dueños.
     */
    public const SEGMENTOS = [
        'duenos' => ['nombre' => 'Captación de dueños', 'icono' => '🏠', 'pregunta' => '¿cuántas exclusivas consigo y en qué paso se caen?'],
        'compradores' => ['nombre' => 'Compradores e inquilinos', 'icono' => '🔑', 'pregunta' => '¿cuántas visitas hacen falta para un cierre?'],
        'legal' => ['nombre' => 'Legal (herencias)', 'icono' => '⚖️', 'pregunta' => '¿cuántos aceptan y cuántos terminan en exclusiva?'],
        'otros' => ['nombre' => 'Sin tipo', 'icono' => '❔', 'pregunta' => 'leads que no dicen qué buscan: clasifícalos al hablar con ellos'],
    ];

    public const ETAPAS_SEGMENTO = [
        'duenos' => ['leads' => 'Leads', 'contesto' => 'Contestaron', 'cita' => 'Visita a su inmueble', 'opinion' => 'Opinión de valor o precio',
            'exclusiva' => 'Exclusiva firmada', 'cierre' => 'Cerrados'],
        'compradores' => ['leads' => 'Leads', 'contesto' => 'Contestaron', 'visita' => 'Visita agendada', 'visita_hecha' => 'Visita hecha',
            'oferta' => 'Oferta o apartado', 'cierre' => 'Cerrados'],
        'legal' => ['leads' => 'Leads', 'contesto' => 'Contestaron', 'llamada' => 'Llamada o Panorama', 'panorama' => 'Panorama enviado',
            'acepto' => 'Aceptó honorarios', 'exclusiva' => 'Terminó en exclusiva'],
        'otros' => ['leads' => 'Leads', 'contesto' => 'Contestaron', 'cita' => 'Cita', 'cierre' => 'Cerrados'],
    ];

    /** Casos del manual de procedimientos (ProtocoloLeads::caso) que son dueños o que buscan. Una sola clasificación. */
    public const CASOS_DUENOS = ['predio_vende', 'predio_analiza', 'predio_chico', 'predio_carta', 'calculadora_valor', 'vendedor', 'propietario_renta'];

    public const CASOS_COMPRADORES = ['portal', 'comprador', 'arrendatario'];

    /** Canales de predio (para el bloque Predios → constructoras del tablero). */
    public const CANALES_PREDIO = ['cartas', 'vende_desarrolladora', 'analiza_predio'];

    public static function segmento(FormSubmission $l): string
    {
        if (! empty(($l->payload ?? [])['panorama'])) {
            return 'legal';   // ya se usó 📞 Modo llamada / Panorama con él
        }
        $caso = rescue(fn () => ProtocoloLeads::caso($l), 'contacto', false);

        return match (true) {
            $caso === 'sucesion' => 'legal',
            in_array($caso, self::CASOS_DUENOS, true) => 'duenos',
            in_array($caso, self::CASOS_COMPRADORES, true) || $l->form_type === 'interes_inmueble' => 'compradores',
            default => 'otros',
        };
    }

    /** Un lead sin tipo que ya es cliente: lo que se marcó en su ficha (interest_types). */
    public static function segmentoPorInteres(array $intereses): ?string
    {
        return match (true) {
            (bool) array_intersect($intereses, ['venta', 'renta_propietario']) => 'duenos',
            (bool) array_intersect($intereses, ['compra', 'renta_inquilino']) => 'compradores',
            default => null,
        };
    }

    private static function filaVacia(string $seg, string $canal): array
    {
        return ['canal' => $canal, 'nombre' => self::CANALES[$canal]] + array_fill_keys(array_keys(self::ETAPAS_SEGMENTO[$seg]), 0)
            + ['comision' => 0.0, 'honorarios' => 0.0];
    }

    /**
     * @return array{filas: Collection, total: array, desde: \Carbon\Carbon, segmentos: array}
     */
    public static function calcular(\Carbon\Carbon $desde, ?\Carbon\Carbon $hasta = null): array
    {
        $hasta ??= now();
        $leads = FormSubmission::query()->whereNull('duplicate_of_id')->whereBetween('created_at', [$desde, $hasta])
            ->orderBy('created_at')->get(['id', 'form_type', 'source_page', 'payload', 'lead_tag', 'utm_source', 'utm_campaign',
                'landing_post_id', 'client_id', 'responded_at', 'contacted_at', 'created_at']);

        // Una persona = su cliente o su lead; manda el primer lead (ya vienen en orden). En cada embudo, el canal es el
        // de su primer lead de ese tipo: quien heredó y luego vende cuenta en Legal y en Dueños.
        $personas = [];
        $porLead = [];      // [persona, embudo, minutos hábiles a la primera respuesta]
        foreach ($leads as $l) {
            $k = $l->client_id ? 'c' . $l->client_id : 'l' . $l->id;
            $seg = self::segmento($l);
            $personas[$k] ??= ['canal' => self::canal($l), 'clientes' => [], 'leads' => [], 'seg' => [], 'renta' => false, 'pan' => []];
            $personas[$k]['leads'][] = $l->id;
            $personas[$k]['seg'][$seg] ??= self::canal($l);
            if ($l->client_id) {
                $personas[$k]['clientes'][$l->client_id] = true;
            }
            if ($l->responded_at || $l->client_id) {
                $personas[$k]['contesto'] = true;
            }
            if ($l->form_type === 'propietario_renta') {
                $personas[$k]['renta'] = true;
            }
            $pan = (array) (($l->payload ?? [])['panorama'] ?? []);
            if ($pan) {
                $personas[$k]['pan']['inicio'] = true;
                if (! empty($pan['enviado_at'])) {
                    $personas[$k]['pan']['enviado'] = true;
                }
                if (($pan['cotizacion_estado'] ?? null) === 'acepto') {
                    $personas[$k]['pan']['acepto'] = true;
                    $personas[$k]['pan']['honorarios'] = ($personas[$k]['pan']['honorarios'] ?? 0) + (float) ($pan['cotizado'] ?? 0);
                }
            }
            $porLead[] = [$k, $seg, $l->contacted_at
                ? PrimerContacto::minutosHabiles(\Carbon\Carbon::parse($l->created_at), \Carbon\Carbon::parse($l->contacted_at)) : null];
        }
        $leadIds = $leads->pluck('id')->all();
        $clienteIds = $leads->pluck('client_id')->filter()->unique()->values()->all();

        // Sin tipo pero ya es cliente: lo que se marcó en su ficha
        $sinTipo = collect($personas)->filter(fn ($p) => array_keys($p['seg']) === ['otros'] && $p['clientes']);
        if ($sinTipo->isNotEmpty() && Schema::hasColumn('clients', 'interest_types')) {
            $intereses = DB::table('clients')->whereIn('id', $sinTipo->flatMap(fn ($p) => array_keys($p['clientes']))->all())->pluck('interest_types', 'id');
            foreach ($sinTipo as $k => $p) {
                $lista = collect(array_keys($p['clientes']))->flatMap(function ($id) use ($intereses) {
                    $v = $intereses[$id] ?? null;
                    $d = is_string($v) ? json_decode($v, true) : $v;

                    return is_array($d) ? $d : ($v ? [$v] : []);
                })->all();
                if ($nuevo = self::segmentoPorInteres($lista)) {
                    $personas[$k]['seg'] = [$nuevo => $p['seg']['otros']];
                }
            }
        }

        $minutos = [];
        $leadsSeg = [];
        foreach ($porLead as [$k, $seg, $min]) {
            $seg = isset($personas[$k]['seg'][$seg]) ? $seg : array_key_first($personas[$k]['seg']);   // «sin tipo» ya ubicado
            $leadsSeg[$seg] = ($leadsSeg[$seg] ?? 0) + 1;
            if ($min !== null) {
                $minutos[$seg][] = $min;
            }
        }

        // ── Citas, visitas y llamadas (las canceladas no cuentan) ──
        $inter = DB::table('interactions')->whereIn('type', ['visit', 'valuation', 'llamada'])
            ->where(fn ($q) => $q->whereIn('form_submission_id', $leadIds ?: [0])->orWhereIn('client_id', $clienteIds ?: [0]))
            ->where(fn ($q) => $q->whereNull('outcome')->orWhereNotIn('outcome', ['cancelada', 'cancelled']))
            ->get(['type', 'form_submission_id', 'client_id', 'outcome', 'completed_at', 'feedback_submitted_at']);
        $valuacionCliente = Schema::hasTable('property_valuations')
            ? DB::table('property_valuations')->join('properties', 'properties.id', '=', 'property_valuations.property_id')
                ->whereIn('properties.client_id', $clienteIds ?: [0])
                ->where(fn ($q) => $q->where('property_valuations.status', 'delivered')->orWhereNotNull('property_valuations.delivered_at'))
                ->pluck('properties.client_id')->flip()
            : collect();
        $acuerdoFirmado = Schema::hasTable('captaciones')
            ? DB::table('captaciones')->whereIn('client_id', $clienteIds ?: [0])->whereNotNull('etapa4_completed_at')->pluck('client_id')->flip()
            : collect();

        // ── Tratos y cierres ──
        $ops = DB::table('operations')->whereNull('cancelled_at')
            ->where(fn ($q) => $q->whereIn('client_id', $clienteIds ?: [0])->orWhereIn('secondary_client_id', $clienteIds ?: [0])->orWhereIn('form_submission_id', $leadIds ?: [0]))
            ->get(['id', 'type', 'stage', 'status', 'client_id', 'secondary_client_id', 'form_submission_id', 'commission_amount', 'closed_at', 'completed_at']);
        $ofertas = Schema::hasTable('purchase_offers') ? DB::table('purchase_offers')->whereIn('client_id', $clienteIds ?: [0])->pluck('client_id')->flip() : collect();
        $rentas = DB::table('rental_processes')->whereNull('cancelled_at')
            ->where(fn ($q) => $q->whereIn('owner_client_id', $clienteIds ?: [0])->orWhereIn('tenant_client_id', $clienteIds ?: [0]))
            ->get(['id', 'stage', 'status', 'owner_client_id', 'tenant_client_id', 'commission_amount', 'operation_id', 'completed_at']);

        // (comparaciones sin tipo estricto: MySQL puede devolver los ids como texto)
        $cerrada = fn ($o) => in_array($o->stage, self::CERRADA, true) || $o->status === 'completed' || $o->closed_at || $o->completed_at;

        $filas = [];
        foreach (array_keys(self::CANALES) as $c) {
            $filas[$c] = ['canal' => $c, 'nombre' => self::CANALES[$c], 'leads' => 0, 'contesto' => 0, 'cita' => 0, 'opinion' => 0, 'exclusiva' => 0, 'trato' => 0, 'cierre' => 0, 'comision' => 0.0];
        }
        $porSeg = array_fill_keys(array_keys(self::SEGMENTOS), []);

        foreach ($personas as $p) {
            $f = &$filas[$p['canal']];
            $cl = array_keys($p['clientes']);
            $f['leads']++;
            $f['contesto'] += ! empty($p['contesto']) ? 1 : 0;

            $mias = $inter->filter(fn ($i) => in_array($i->form_submission_id, $p['leads']) || in_array($i->client_id, $cl));
            $cita = $mias->whereIn('type', ['visit', 'valuation'])->isNotEmpty();
            $visitas = $mias->where('type', 'visit');
            $visitaHecha = $visitas->contains(fn ($i) => ($i->completed_at && $i->outcome !== 'no_asistio') || $i->feedback_submitted_at);
            $llamada = $mias->where('type', 'llamada')->isNotEmpty() || ! empty($p['pan']['inicio']);
            $opinion = collect($cl)->contains(fn ($id) => $valuacionCliente->has($id));

            $suyas = $ops->filter(fn ($o) => in_array($o->client_id, $cl) || in_array($o->form_submission_id, $p['leads']));
            $comoComprador = $ops->filter(fn ($o) => in_array($o->secondary_client_id, $cl));
            $rentasDueno = $rentas->filter(fn ($r) => in_array($r->owner_client_id, $cl));
            $rentasInquilino = $rentas->filter(fn ($r) => in_array($r->tenant_client_id, $cl));

            $exclusiva = $suyas->contains(fn ($o) => in_array($o->type, ['venta', 'renta'], true) || ($o->type === 'captacion' && $o->stage === 'exclusiva'))
                || $rentasDueno->isNotEmpty() || collect($cl)->contains(fn ($id) => $acuerdoFirmado->has($id));
            $oferta = $comoComprador->isNotEmpty() || $rentasInquilino->isNotEmpty() || collect($cl)->contains(fn ($id) => $ofertas->has($id));
            $trato = $exclusiva || $oferta;

            $cerradasDueno = $suyas->filter(fn ($o) => in_array($o->type, ['venta', 'renta'], true) && $cerrada($o));
            $rentaCerrada = fn ($r) => in_array($r->stage, ['entrega', 'activo', 'renovacion', 'cerrado'], true) || $r->completed_at;
            $cierreDueno = $cerradasDueno->isNotEmpty() || $rentasDueno->contains($rentaCerrada);
            $cierreComprador = $comoComprador->contains($cerrada) || $rentasInquilino->contains($rentaCerrada)
                || $suyas->contains(fn ($o) => in_array($o->type, ['comprador', 'inquilino'], true) && $cerrada($o));
            $cierre = $cierreDueno || $cierreComprador;
            $esRenta = $p['renta'] || $rentasDueno->isNotEmpty() || $suyas->contains(fn ($o) => $o->type === 'renta');

            // Comisión: operaciones cerradas del dueño + tratos de renta del dueño cerrados que no tengan operación
            $comision = (float) $cerradasDueno->sum('commission_amount')
                + (float) $rentasDueno->filter(fn ($r) => ! $r->operation_id && $rentaCerrada($r))->sum('commission_amount');

            $f['cita'] += ($cita || $opinion || $trato || $cierre) ? 1 : 0;   // quien ya tiene trato pasó por una cita
            $f['opinion'] += $opinion ? 1 : 0;
            $f['exclusiva'] += $exclusiva ? 1 : 0;
            $f['trato'] += ($trato || $cierre) ? 1 : 0;
            $f['cierre'] += $cierre ? 1 : 0;
            $f['comision'] += $comision;
            unset($f);

            // ── Por embudo (quien llegó a una etapa posterior pasó por las anteriores) ──
            foreach ($p['seg'] as $seg => $canal) {
                $s = $porSeg[$seg][$canal] ?? self::filaVacia($seg, $canal);
                $s['leads']++;
                $s['contesto'] += ! empty($p['contesto']) ? 1 : 0;
                if ($seg === 'duenos') {
                    $op = $opinion || ($esRenta && $exclusiva);   // al dueño que renta no siempre se le hace opinión: cuenta el precio acordado
                    $s['cita'] += ($cita || $op || $exclusiva || $cierreDueno) ? 1 : 0;
                    $s['opinion'] += $op ? 1 : 0;
                    $s['exclusiva'] += $exclusiva ? 1 : 0;
                    $s['cierre'] += $cierreDueno ? 1 : 0;
                    $s['comision'] += $comision;
                } elseif ($seg === 'compradores') {
                    $s['visita'] += ($visitas->isNotEmpty() || $visitaHecha || $oferta || $cierreComprador) ? 1 : 0;
                    $s['visita_hecha'] += ($visitaHecha || $oferta || $cierreComprador) ? 1 : 0;
                    $s['oferta'] += ($oferta || $cierreComprador) ? 1 : 0;
                    $s['cierre'] += $cierreComprador ? 1 : 0;
                } elseif ($seg === 'legal') {
                    $s['llamada'] += ($llamada || ! empty($p['pan']['enviado']) || ! empty($p['pan']['acepto']) || $exclusiva) ? 1 : 0;
                    $s['panorama'] += ! empty($p['pan']['enviado']) ? 1 : 0;
                    $s['acepto'] += ! empty($p['pan']['acepto']) ? 1 : 0;
                    $s['exclusiva'] += $exclusiva ? 1 : 0;
                    $s['honorarios'] += (float) ($p['pan']['honorarios'] ?? 0);
                } else {
                    $s['cita'] += ($cita || $trato || $cierre) ? 1 : 0;
                    $s['cierre'] += $cierre ? 1 : 0;
                }
                $porSeg[$seg][$canal] = $s;
            }
        }

        $filas = collect($filas)->filter(fn ($f) => $f['leads'] > 0)->sortByDesc(fn ($f) => [$f['comision'], $f['cierre'], $f['trato'], $f['leads']])->values();
        $total = ['nombre' => 'Total'] + collect(['leads', 'contesto', 'cita', 'opinion', 'exclusiva', 'trato', 'cierre', 'comision'])->mapWithKeys(fn ($k) => [$k => $filas->sum($k)])->all();

        $segmentos = [];
        foreach (self::SEGMENTOS as $seg => $info) {
            $fs = collect($porSeg[$seg])->sortByDesc(fn ($f) => [$f['cierre'] ?? $f['exclusiva'] ?? 0, $f['leads']])->values();
            $claves = array_merge(array_keys(self::ETAPAS_SEGMENTO[$seg]), ['comision', 'honorarios']);
            $m = collect($minutos[$seg] ?? [])->sort()->values();
            $contactados = $m->count();
            $segmentos[$seg] = $info + [
                'etapas' => self::ETAPAS_SEGMENTO[$seg],
                'filas' => $fs,
                'total' => collect($claves)->mapWithKeys(fn ($k) => [$k => $fs->sum($k)])->all(),
                'leads_crudos' => $leadsSeg[$seg] ?? 0,
                'contactados_pct' => self::pct($contactados, $leadsSeg[$seg] ?? 0),
                'mediana_horas' => $contactados ? round($m[intdiv($contactados, 2)] / 60, 1) : null,
            ];
        }

        return ['filas' => $filas, 'total' => $total, 'desde' => $desde, 'hasta' => $hasta, 'segmentos' => $segmentos];
    }

    public static function pct(int|float $a, int|float $b): ?float
    {
        return $b > 0 ? round($a * 100 / $b) : null;
    }
}
