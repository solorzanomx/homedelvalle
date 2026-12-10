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
 *   2. Visita u opinión de valor — visita (Interaction visit/valuation, del lead o del cliente) u opinión de valor
 *      de un inmueble suyo (property_valuations).
 *   3. Trato — dueño: operación de venta/renta o captación en Acuerdo de Representación; comprador/inquilino:
 *      oferta, comprador ligado a una venta o inquilino de un trato de renta.
 *   4. Cerrado — operación (venta/renta) cerrada o completada, o trato de renta entregado/activo/cerrado.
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

    public const ETAPAS = ['leads' => 'Leads', 'contesto' => 'Contestaron', 'visita' => 'Visita u opinión de valor', 'trato' => 'Trato', 'cierre' => 'Cerrados'];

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
     * @return array{filas: Collection, total: array, desde: \Carbon\Carbon}
     */
    public static function calcular(\Carbon\Carbon $desde, ?\Carbon\Carbon $hasta = null): array
    {
        $hasta ??= now();
        $leads = FormSubmission::query()->whereNull('duplicate_of_id')->whereBetween('created_at', [$desde, $hasta])
            ->orderBy('created_at')->get(['id', 'form_type', 'source_page', 'payload', 'lead_tag', 'utm_source', 'utm_campaign',
                'landing_post_id', 'client_id', 'responded_at', 'created_at']);

        // Una persona = su cliente o su lead; manda el primer lead (ya vienen en orden)
        $personas = [];
        foreach ($leads as $l) {
            $k = $l->client_id ? 'c' . $l->client_id : 'l' . $l->id;
            $personas[$k] ??= ['canal' => self::canal($l), 'clientes' => [], 'leads' => []];
            $personas[$k]['leads'][] = $l->id;
            if ($l->client_id) {
                $personas[$k]['clientes'][$l->client_id] = true;
            }
            if ($l->responded_at || $l->client_id) {
                $personas[$k]['contesto'] = true;
            }
        }
        $leadIds = $leads->pluck('id')->all();
        $clienteIds = $leads->pluck('client_id')->filter()->unique()->values()->all();

        // ── Visitas y opiniones de valor ──
        $visitaLead = DB::table('interactions')->whereIn('type', ['visit', 'valuation'])->whereIn('form_submission_id', $leadIds ?: [0])->pluck('form_submission_id')->flip();
        $visitaCliente = DB::table('interactions')->whereIn('type', ['visit', 'valuation'])->whereIn('client_id', $clienteIds ?: [0])->pluck('client_id')->flip();
        $valuacionCliente = Schema::hasTable('property_valuations')
            ? DB::table('property_valuations')->join('properties', 'properties.id', '=', 'property_valuations.property_id')
                ->whereIn('properties.client_id', $clienteIds ?: [0])->pluck('properties.client_id')->flip()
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
            $filas[$c] = ['canal' => $c, 'nombre' => self::CANALES[$c], 'leads' => 0, 'contesto' => 0, 'visita' => 0, 'trato' => 0, 'cierre' => 0, 'comision' => 0.0];
        }

        foreach ($personas as $p) {
            $f = &$filas[$p['canal']];
            $cl = array_keys($p['clientes']);
            $f['leads']++;
            $f['contesto'] += ! empty($p['contesto']) ? 1 : 0;

            $visita = collect($p['leads'])->contains(fn ($id) => $visitaLead->has($id))
                || collect($cl)->contains(fn ($id) => $visitaCliente->has($id) || $valuacionCliente->has($id));

            $suyas = $ops->filter(fn ($o) => in_array($o->client_id, $cl) || in_array($o->form_submission_id, $p['leads']));
            $comoComprador = $ops->filter(fn ($o) => in_array($o->secondary_client_id, $cl));
            $rentasDueno = $rentas->filter(fn ($r) => in_array($r->owner_client_id, $cl));
            $rentasInquilino = $rentas->filter(fn ($r) => in_array($r->tenant_client_id, $cl));

            $trato = $suyas->contains(fn ($o) => in_array($o->type, ['venta', 'renta'], true) || ($o->type === 'captacion' && $o->stage === 'exclusiva'))
                || $comoComprador->isNotEmpty() || $rentasDueno->isNotEmpty() || $rentasInquilino->isNotEmpty()
                || collect($cl)->contains(fn ($id) => $ofertas->has($id));

            $cerradasDueno = $suyas->filter(fn ($o) => in_array($o->type, ['venta', 'renta'], true) && $cerrada($o));
            $rentaCerrada = fn ($r) => in_array($r->stage, ['entrega', 'activo', 'renovacion', 'cerrado'], true) || $r->completed_at;
            $cierre = $cerradasDueno->isNotEmpty() || $comoComprador->contains($cerrada)
                || $rentasDueno->contains($rentaCerrada) || $rentasInquilino->contains($rentaCerrada);

            // Comisión: operaciones cerradas del dueño + tratos de renta del dueño cerrados que no tengan operación
            $comision = (float) $cerradasDueno->sum('commission_amount')
                + (float) $rentasDueno->filter(fn ($r) => ! $r->operation_id && $rentaCerrada($r))->sum('commission_amount');

            $f['visita'] += ($visita || $trato || $cierre) ? 1 : 0;   // quien ya tiene trato pasó por la etapa anterior
            $f['trato'] += ($trato || $cierre) ? 1 : 0;
            $f['cierre'] += $cierre ? 1 : 0;
            $f['comision'] += $comision;
            unset($f);
        }

        $filas = collect($filas)->filter(fn ($f) => $f['leads'] > 0)->sortByDesc(fn ($f) => [$f['comision'], $f['cierre'], $f['trato'], $f['leads']])->values();
        $total = ['nombre' => 'Total'] + collect(['leads', 'contesto', 'visita', 'trato', 'cierre', 'comision'])->mapWithKeys(fn ($k) => [$k => $filas->sum($k)])->all();

        return ['filas' => $filas, 'total' => $total, 'desde' => $desde];
    }

    public static function pct(int|float $a, int|float $b): ?float
    {
        return $b > 0 ? round($a * 100 / $b) : null;
    }
}
