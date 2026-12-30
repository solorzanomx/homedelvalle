{{-- Opinión de Valor — CUERPO (rediseño 2026-12-15, docs/funcionalidades/observatorio-y-valuacion.md).
     App\Support\OpinionValorPdf le pone portada (_pdf_portada) y el encabezado/pie de cada hoja (plantillas de Chrome).
     El contenido corre seguido: las secciones no fuerzan hoja nueva (antes quedaban medias hojas en blanco) y ninguna
     tarjeta se parte entre dos hojas. Los cálculos viven en _pdf_datos.php y App\Support\OpinionValorReporte. --}}
@php
include(resource_path('views/admin/valuations/_pdf_datos.php'));

$sdPdf = $valuation->seduvi_data;
$conSeduvi = is_array($sdPdf) && ($sdPdf['encontrado'] ?? false);
$rep = \App\Support\OpinionValorReporte::datos($valuation);
$sec = new class { public int $n = 0; public function next(): string { return str_pad((string) ++$this->n, 2, '0', STR_PAD_LEFT); } };

// Características (solo las que tienen dato)
$charCells = [];
if ($address) $charCells[] = ['Dirección', $address, 2];
$charCells[] = ['Colonia', $colonia];
$charCells[] = ['Tipo', $typeLabel];
$charCells[] = ['Antigüedad', ($valuation->input_age_years ? $valuation->input_age_years . ' años' : $ageLabel)];
$charCells[] = ['Conservación', $condLabel];
if ($valuation->input_m2_total) $charCells[] = ['Superficie total', number_format($valuation->input_m2_total, 0) . ' m²'];
if ($valuation->input_m2_const) $charCells[] = ['Construcción', number_format($valuation->input_m2_const, 0) . ' m²'];
$charCells[] = ['Recámaras', $valuation->input_bedrooms ?? '—'];
$charCells[] = ['Baños', $valuation->bathrooms_display];
$charCells[] = ['Estacionamiento', ($valuation->input_parking ?? 0) . ' cajón' . (($valuation->input_parking ?? 0) == 1 ? '' : 'es')];
if ($valuation->input_floor) $charCells[] = ['Piso', $valuation->input_floor];
$charCells[] = ['Elevador', $valuation->input_has_elevator ? 'Sí' : 'No'];
if ($valuation->input_type === 'apartment') {
    if ($valuation->input_unit_position) $charCells[] = ['Posición', $valuation->input_unit_position === 'exterior' ? 'Exterior' : 'Interior'];
    if ($valuation->input_orientation)  $charCells[] = ['Orientación', ucfirst($valuation->input_orientation)];
    if ($valuation->input_seismic_status && $valuation->input_seismic_status !== 'none')
        $charCells[] = ['Historial sísmico', match ($valuation->input_seismic_status) {
            'damaged_repaired' => 'Daño reparado', 'damaged_reinforced' => 'Daño reforzado', 'unknown' => 'Desconocido', default => '—' }];
}
if ($valuation->input_renovation_year) $charCells[] = ['Última remodelación', (string) $valuation->input_renovation_year];
if ($valuation->input_street_type)   $charCells[] = ['Entorno', $valuation->street_type_label];
if ($valuation->input_views)         $charCells[] = ['Vistas', $valuation->views_label];
if ($valuation->input_legal_status)  $charCells[] = ['Situación legal', $valuation->legal_status_label];
if ($valuation->input_maintenance_fee) $charCells[] = ['Mantenimiento', '$' . number_format($valuation->input_maintenance_fee) . '/mes'];

$tags = array_values(array_filter([
    $valuation->input_has_rooftop ? 'Rooftop' : null, $valuation->input_has_balcony ? 'Balcón' : null,
    $valuation->input_has_service_room ? 'Cuarto de servicio' : null, $valuation->input_has_storage ? 'Bodega' : null,
    $valuation->input_has_gym ? 'Gimnasio' : null, $valuation->input_has_pool ? 'Alberca' : null, $valuation->input_has_lobby ? 'Lobby' : null,
    $valuation->input_has_doorman ? 'Vigilancia 24 h' : null, $valuation->input_has_security_cameras ? 'Cámaras' : null,
    $valuation->input_has_intercom ? 'Interfón' : null, $valuation->input_has_alarm ? 'Alarma' : null,
    $valuation->input_has_natural_gas ? 'Gas natural' : null, $valuation->input_has_cistern ? 'Cisterna' : null,
]));

$maxAdj = max(0.0001, (float) $valuation->adjustments->max(fn ($a) => abs((float) $a->adjustment_value)));
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>{{ $folio }} — Opinión de Valor — {{ $colonia }}</title>
<style>
{!! $brandCssVars !!}
@if($b64Inter)
@font-face { font-family: 'Inter'; font-style: normal; font-weight: 100 900; src: url('data:font/woff2;base64,{{ $b64Inter }}') format('woff2'); }
@endif
*, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
html, body { font-family: 'Inter', Arial, sans-serif; font-size: 10.5px; color: #1e293b; line-height: 1.55; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
body { padding: 0 16mm; }

/* ── Sección ─────────────────────────────────────────────── */
.sec { margin-top: 9mm; }
.sec:first-child { margin-top: 2mm; }
.sec-hd { display: flex; align-items: baseline; gap: 10px; margin-bottom: 4mm; break-after: avoid; page-break-after: avoid; }
.sec-n { font-size: 10px; font-weight: 800; color: var(--hdv-accent); letter-spacing: 1px; }
.sec-t { font-size: 17px; font-weight: 800; color: var(--hdv-navy); letter-spacing: -.3px; }
.sec-s { font-size: 9.5px; color: #64748b; margin: -2.5mm 0 4mm; }
.lbl { font-size: 7.5px; letter-spacing: 1.4px; text-transform: uppercase; color: #8a94a6; font-weight: 700; }
.nb { break-inside: avoid; page-break-inside: avoid; }
.card { border: 1px solid #e6eaf0; border-radius: 12px; padding: 12px 14px; background: #fff; }
.suave { background: #f6f8fb; border-color: #eef1f5; }

/* ── Resumen ─────────────────────────────────────────────── */
.hero { background: var(--hdv-navy); color: #fff; border-radius: 16px; padding: 18px 22px; display: flex; gap: 18px; align-items: center; position: relative; overflow: hidden; }
.hero svg { position: absolute; right: -60px; bottom: -70px; width: 200px; opacity: .3; }
.hero .lbl { color: #93c5fd; }
.hero .num { font-size: 38px; font-weight: 800; letter-spacing: -1.5px; line-height: 1.05; margin-top: 4px; }
.hero .num small { font-size: 11px; color: rgba(255,255,255,.55); font-weight: 600; letter-spacing: 0; margin-left: 4px; }
.hero .meta { font-size: 10px; color: rgba(255,255,255,.75); margin-top: 4px; }
.hero .pill { display: inline-block; font-size: 8.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .6px; padding: 4px 10px; border-radius: 99px; margin-top: 8px; }
.hero-kpis { margin-left: auto; display: grid; grid-template-columns: 1fr 1fr; gap: 6px; position: relative; z-index: 1; }
.hero-kpis div { background: rgba(255,255,255,.08); border-radius: 10px; padding: 7px 11px; min-width: 92px; }
.hero-kpis .lbl { color: rgba(255,255,255,.55); font-size: 6.8px; }
.hero-kpis b { display: block; font-size: 13px; font-weight: 800; margin-top: 1px; }

.rango { margin-top: 4mm; }
.rv { position: relative; height: 64px; margin: 0 10px; }
.rv-track { position: absolute; top: 28px; left: 0; right: 0; height: 8px; border-radius: 99px; background: #eef1f5; }
.rv-band { position: absolute; top: 28px; height: 8px; border-radius: 99px; background: linear-gradient(90deg, #bfdbfe, #2563eb); }
.rv-tick { position: absolute; top: 24px; width: 2px; height: 16px; background: #94a3b8; transform: translateX(-50%); }
.rv-k { position: absolute; top: 4px; transform: translateX(-50%); font-size: 7.5px; text-transform: uppercase; letter-spacing: 1px; color: #8a94a6; font-weight: 700; white-space: nowrap; }
.rv-v { position: absolute; top: 44px; transform: translateX(-50%); font-size: 10px; font-weight: 700; color: #475569; white-space: nowrap; }
.rv-pin { position: absolute; top: 22px; width: 20px; height: 20px; border-radius: 50%; background: var(--hdv-navy); border: 4px solid #fff; box-shadow: 0 0 0 2px var(--hdv-navy); transform: translateX(-50%); }
.rv-pin-k { color: var(--hdv-navy); }
.rv-pin-v { color: var(--hdv-navy); font-weight: 800; font-size: 11px; }

.dos { display: grid; grid-template-columns: 1.05fr 1fr; gap: 10px; margin-top: 4mm; }
.mapa { border-radius: 12px; overflow: hidden; height: 62mm; background: #f1f5f9; }
.mapa img { width: 100%; height: 100%; object-fit: cover; display: block; }
.notas { display: flex; flex-direction: column; gap: 8px; }
.nota { display: flex; gap: 9px; align-items: flex-start; }
.nota i { flex: 0 0 18px; height: 18px; border-radius: 50%; background: #dbeafe; color: #1d4ed8; font-style: normal; font-weight: 800; font-size: 8.5px; display: flex; align-items: center; justify-content: center; }
.nota p { font-size: 10px; color: #334155; line-height: 1.55; }

/* ── Características ─────────────────────────────────────── */
.chars { display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px; }
.chars .card { padding: 8px 11px; border-radius: 10px; }
.chars b { display: block; font-size: 11.5px; color: var(--hdv-navy); font-weight: 700; margin-top: 2px; line-height: 1.3; }
.chips { margin-top: 3mm; display: flex; flex-wrap: wrap; gap: 5px; }
.chips span { font-size: 9px; font-weight: 600; color: #1d4ed8; background: #eff6ff; border: 1px solid #dbeafe; padding: 3px 9px; border-radius: 99px; }

/* ── Waterfall ───────────────────────────────────────────── */
.wf { width: 100%; border-collapse: separate; border-spacing: 0; }
.wf th { font-size: 7.5px; text-transform: uppercase; letter-spacing: 1px; color: #8a94a6; font-weight: 700; text-align: left; padding: 0 8px 6px; }
.wf th.r, .wf td.r { text-align: right; }
.wf td { padding: 7px 8px; border-top: 1px solid #eef1f5; vertical-align: middle; }
.wf tr { break-inside: avoid; }
.wf .f { font-weight: 600; color: #0f172a; font-size: 10px; }
.wf .x { font-size: 8.5px; color: #8a94a6; line-height: 1.4; margin-top: 1px; }
.barra { position: relative; height: 10px; width: 120px; }
.barra::before { content: ''; position: absolute; left: 50%; top: -3px; bottom: -3px; width: 1px; background: #cbd5e1; }
.barra span { position: absolute; top: 0; height: 10px; border-radius: 3px; min-width: 3px; }
.pos { color: #047857; font-weight: 800; }
.neg { color: #b91c1c; font-weight: 800; }
.wf .base td { background: #f6f8fb; }
.wf .base td:first-child { border-radius: 10px 0 0 10px; } .wf .base td:last-child { border-radius: 0 10px 10px 0; }
.wf .total td { background: var(--hdv-navy); color: #fff; font-weight: 800; border-top: 0; }
.wf .total td:first-child { border-radius: 10px 0 0 10px; } .wf .total td:last-child { border-radius: 0 10px 10px 0; }
.antes { color: #94a3b8; font-size: 9.5px; }
.desp { font-weight: 800; color: var(--hdv-navy); }

/* ── Tablas de comparables ───────────────────────────────── */
.tabla { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 9.5px; }
.tabla th { background: #f1f5f9; font-size: 7.3px; text-transform: uppercase; letter-spacing: .8px; color: #64748b; font-weight: 700; padding: 7px 7px; text-align: left; }
.tabla th:first-child { border-radius: 8px 0 0 8px; } .tabla th:last-child { border-radius: 0 8px 8px 0; }
.tabla td { padding: 6px 7px; border-bottom: 1px solid #f1f5f9; }
.tabla tr { break-inside: avoid; }
.tabla .r { text-align: right; font-variant-numeric: tabular-nums; }
.tabla .h { font-weight: 800; color: var(--hdv-navy); }

/* ── Estrategia ──────────────────────────────────────────── */
.tres { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
.op { border: 1px solid #e6eaf0; border-radius: 14px; padding: 13px 14px; }
.op.rec { background: var(--hdv-navy); color: #fff; border-color: var(--hdv-navy); position: relative; }
.op .t { font-size: 8px; letter-spacing: 1.2px; text-transform: uppercase; font-weight: 800; color: #64748b; }
.op.rec .t { color: #93c5fd; }
.op .badge { position: absolute; top: -8px; right: 12px; background: var(--hdv-accent); color: #fff; font-size: 7.5px; font-weight: 800; letter-spacing: .8px; text-transform: uppercase; padding: 3px 8px; border-radius: 99px; }
.op .p { font-size: 19px; font-weight: 800; letter-spacing: -.5px; margin-top: 6px; color: var(--hdv-navy); }
.op.rec .p { color: #fff; }
.op .c { font-size: 8.5px; color: #64748b; margin-top: 2px; }
.op.rec .c { color: rgba(255,255,255,.65); }
.op .d { font-size: 9px; color: #334155; margin-top: 7px; line-height: 1.45; }
.op.rec .d { color: rgba(255,255,255,.85); }
.linea { display: flex; justify-content: space-between; padding: 4px 0; font-size: 10px; }
.linea.tot { border-top: 1.5px solid var(--hdv-navy); margin-top: 4px; padding-top: 7px; font-weight: 800; color: var(--hdv-navy); font-size: 11.5px; }

/* ── Lectura de mercado ──────────────────────────────────── */
.lead { font-size: 11px; color: #334155; line-height: 1.75; }
.fr { border-radius: 12px; padding: 12px 14px; }
.fr.v { background: #ecfdf5; } .fr.a { background: #fffbeb; }
.fr .lbl { color: #047857; } .fr.a .lbl { color: #b45309; }
.fr p { font-size: 9.8px; color: #334155; margin-top: 4px; line-height: 1.6; }
.recom { border-radius: 14px; padding: 14px 16px; background: #eff6ff; border-left: 4px solid var(--hdv-accent); }
.recom p { font-size: 10.5px; color: #0f172a; line-height: 1.7; margin-top: 4px; }
.kf { margin-top: 3mm; display: flex; flex-direction: column; gap: 4px; }
.kf div { font-size: 9.8px; color: #334155; padding-left: 14px; position: relative; }
.kf div::before { content: ''; position: absolute; left: 2px; top: 6px; width: 6px; height: 6px; border-radius: 50%; background: var(--hdv-accent); }

/* ── Cierre ──────────────────────────────────────────────── */
.cierre { background: var(--hdv-navy); color: #fff; border-radius: 16px; padding: 18px 22px; display: grid; grid-template-columns: 1.3fr 1fr 1fr 1fr; gap: 14px; align-items: center; position: relative; overflow: hidden; }
.cierre .lbl { color: rgba(255,255,255,.5); }
.cierre h3 { font-size: 15px; font-weight: 800; line-height: 1.25; }
.cierre p { font-size: 9px; color: rgba(255,255,255,.7); margin-top: 4px; }
.cierre b { display: block; font-size: 11px; margin-top: 2px; }

.nota-legal { font-size: 8px; color: #8a94a6; line-height: 1.55; margin-top: 3mm; }
.salto { break-before: page; page-break-before: always; }
</style>
</head>
<body>

{{-- ══ 01 · RESUMEN ══════════════════════════════════════════════════════════ --}}
<div class="sec">
    <div class="sec-hd"><span class="sec-n">{{ $sec->next() }}</span><span class="sec-t">Resumen del valor</span></div>

    @if($sug)
    <div class="hero nb">
        <svg viewBox="0 0 200 160" fill="none"><path d="M10 150 V70 L100 12 L190 70 V150" stroke="#2563eb" stroke-opacity=".45" stroke-width="16"/></svg>
        <div style="position:relative;z-index:1">
            <div class="lbl">Precio de salida recomendado</div>
            <div class="num">{{ $fmt($sug) }}<small>MXN</small></div>
            <div class="meta">{{ $fmt($valuation->adjusted_price_m2) }}/m² ajustado · {{ number_format($valuation->effective_m2, 0) }} m² · {{ $colonia }}</div>
            @if($diagLabel)<span class="pill" style="background:{{ $diagColor[0] }};color:{{ $diagColor[1] }}">{{ $diagLabel }}</span>@endif
        </div>
        <div class="hero-kpis">
            <div><span class="lbl">Valor estimado</span><b>{{ $fmt($mid) }}</b></div>
            <div><span class="lbl">Base de la zona</span><b>{{ $fmt($valuation->base_price_m2) }}/m²</b></div>
            <div><span class="lbl">Ajuste por tu inmueble</span><b>{{ ($adjTotal >= 0 ? '+' : '') . $adjTotal }}%</b></div>
            <div><span class="lbl">Confianza</span><b>{{ $confidLabel }}</b></div>
        </div>
    </div>
    @endif

    @if($low && $high)
    <div class="card rango nb">
        <div class="lbl">Rango de valor estimado</div>
        <div class="rv">
            <div class="rv-track"></div>
            <div class="rv-band" style="left:{{ $pLow }}%;width:{{ max(1, $pHigh - $pLow) }}%"></div>
            @foreach([['Mínimo', $low, $pLow], ['Medio', $mid, $pMid], ['Máximo', $high, $pHigh]] as [$k, $v, $p])
                <div class="rv-tick" style="left:{{ $p }}%"></div>
                <div class="rv-k" style="left:{{ $p }}%">{{ $k }}</div>
                <div class="rv-v" style="left:{{ $p }}%">{{ $fmt($v) }}</div>
            @endforeach
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;font-size:9.5px;color:#64748b;margin-top:-2px">
            <span>La franja es el rango en que normalmente cerraría una venta como la tuya.</span>
            <span style="color:var(--hdv-navy);font-weight:800">Publicar en {{ $fmt($sug) }}</span>
        </div>
    </div>
    @endif

    <div class="dos nb">
        <div class="mapa">
            @if($mapUrl)<img src="{{ $mapUrl }}" alt="Zona {{ $colonia }}">@else
            <div style="height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#64748b"><b style="font-size:15px;color:var(--hdv-navy)">{{ $colonia }}</b>Benito Juárez · CDMX</div>@endif
        </div>
        <div class="card notas">
            <div class="lbl">A considerar</div>
            @foreach($considerations as $i => $note)
            <div class="nota"><i>{{ $i + 1 }}</i><p>{{ $note }}</p></div>
            @endforeach
        </div>
    </div>
</div>

{{-- ══ 02 · TU INMUEBLE ══════════════════════════════════════════════════════ --}}
<div class="sec">
    <div class="sec-hd"><span class="sec-n">{{ $sec->next() }}</span><span class="sec-t">Tu inmueble</span></div>
    <div class="chars">
        @foreach($charCells as $c)
        <div class="card suave nb" @if(($c[2] ?? 1) > 1) style="grid-column:span 2" @endif><span class="lbl">{{ $c[0] }}</span><b>{{ $c[1] }}</b></div>
        @endforeach
    </div>
    @if($tags)
    <div class="chips">@foreach($tags as $t)<span>{{ $t }}</span>@endforeach</div>
    @endif
</div>

{{-- ══ 03 · CÓMO LLEGAMOS AL VALOR ═══════════════════════════════════════════ --}}
@if($valuation->adjustments->isNotEmpty())
<div class="sec nb">
    <div class="sec-hd"><span class="sec-n">{{ $sec->next() }}</span><span class="sec-t">Cómo llegamos al valor</span></div>
    <p class="sec-s">Partimos del precio por m² de tu zona y lo ajustamos por lo que hace a tu inmueble distinto. Verde suma, rojo resta.</p>
    <table class="wf">
        <tr><th>Factor</th><th style="width:130px">Efecto</th><th class="r" style="width:50px">Ajuste</th><th class="r" style="width:80px">Antes</th><th class="r" style="width:84px">Después</th></tr>
        <tr class="base">
            <td><div class="f">Precio base · {{ $colonia }}</div>@if($valuation->snapshot)<div class="x">{{ $valuation->snapshot->age_label ?? '' }}</div>@endif</td>
            <td></td><td class="r antes">—</td><td class="r antes">—</td><td class="r desp">{{ $fmt($valuation->base_price_m2) }}/m²</td>
        </tr>
        @foreach($valuation->adjustments as $adj)
        @php $v = (float) $adj->adjustment_value; $w = round(abs($v) / $maxAdj * 50, 1); @endphp
        <tr>
            <td><div class="f">{{ $adj->factor_label }}</div>@if($adj->explanation)<div class="x">{{ $adj->explanation }}</div>@endif</td>
            <td><div class="barra"><span style="{{ $v >= 0 ? 'left:50%;background:#10b981' : 'right:50%;background:#ef4444' }};width:{{ $w }}%"></span></div></td>
            <td class="r {{ $v >= 0 ? 'pos' : 'neg' }}">{{ $adj->formatted_value }}</td>
            <td class="r antes">{{ $fmt($adj->price_before) }}</td>
            <td class="r desp">{{ $fmt($adj->price_after) }}</td>
        </tr>
        @endforeach
        <tr class="total">
            <td>Precio ajustado de tu inmueble</td><td></td>
            <td class="r">{{ ($adjTotal >= 0 ? '+' : '') . $adjTotal }}%</td><td></td>
            <td class="r">{{ $fmt($valuation->adjusted_price_m2) }}/m²</td>
        </tr>
    </table>
</div>
@endif

{{-- ══ 04 · TU INMUEBLE EN SU MERCADO ════════════════════════════════════════ --}}
@if($rep['posicion'] || $rep['comparables'] || ! empty($rep['plusvalia']))
<div class="sec">
    <div class="sec-hd"><span class="sec-n">{{ $sec->next() }}</span><span class="sec-t">Tu inmueble en su mercado</span></div>

    @if($rep['posicion'])
    @php
        $po = $rep['posicion'];
        $lo = $po['p10'] * 0.95; $hi = $po['p90'] * 1.05; $span = max(1, $hi - $lo);
        $x = fn ($v) => max(2, min(98, round(($v - $lo) / $span * 100, 1)));
    @endphp
    <div class="card nb" style="margin-bottom:4mm">
        <div style="font-size:12.5px;font-weight:800;color:var(--hdv-navy)">{{ $po['frase'] }}.</div>
        <div style="font-size:9.5px;color:#64748b;margin-top:2px">Comparado con {{ $po['n'] }} inmuebles de su misma antigüedad en venta hoy en {{ $po['donde'] }}, en precio de cierre estimado por m².</div>
        <div class="rv" style="margin-top:4px">
            <div class="rv-track"></div>
            <div class="rv-band" style="left:{{ $x($po['p25']) }}%;width:{{ $x($po['p75']) - $x($po['p25']) }}%;background:#bfdbfe"></div>
            <div class="rv-tick" style="left:{{ $x($po['p50']) }}%"></div>
            <div class="rv-k" style="left:{{ $x($po['p50']) }}%">Mediana {{ $fmt($po['p50']) }}</div>
            <div class="rv-pin" style="left:{{ $x($po['pm2']) }}%;background:var(--hdv-accent);box-shadow:0 0 0 2px var(--hdv-accent)"></div>
            <div class="rv-v rv-pin-v" style="left:{{ $x($po['pm2']) }}%;color:var(--hdv-accent)">Tu inmueble {{ $fmt($po['pm2']) }}/m²</div>
            <div class="rv-v" style="left:2%;transform:none;font-size:8.5px;color:#94a3b8;font-weight:500">{{ $fmt($po['p10']) }}</div>
            <div class="rv-v" style="left:auto;right:0;transform:none;font-size:8.5px;color:#94a3b8;font-weight:500">{{ $fmt($po['p90']) }}</div>
        </div>
        <div style="font-size:8.5px;color:#94a3b8">Franja azul: la mitad central del mercado (del 25% al 75%).</div>
    </div>
    @endif

    @if(! empty($rep['plusvalia']))
    @php $pv = $rep['plusvalia']; $pc = fn ($v) => ($v >= 0 ? '+' : '−') . number_format(abs($v), 1) . '%'; @endphp
    {{-- Plusvalía de la zona, fuente oficial (Índice SHF, avalúos): BJ a 5 años + último año, nunca el nacional --}}
    <div class="card nb" style="margin-bottom:4mm;display:flex;gap:10px;align-items:center">
        <div style="flex:1">
            <div class="lbl">Plusvalía de la zona · fuente oficial</div>
            <div style="font-size:10px;color:#334155;margin-top:3px;line-height:1.45">El valor de la vivienda en Benito Juárez subió <b>{{ $pc($pv['bj5']) }} en cinco años</b> y {{ $pc($pv['bj1']) }} en el último año. Lo mide la Sociedad Hipotecaria Federal con avalúos (valor de cierre), al {{ $pv['periodo'] }}.</div>
        </div>
        <div style="text-align:center;min-width:24mm"><div style="font-size:17px;font-weight:800;color:var(--hdv-navy)">{{ $pc($pv['bj5']) }}</div><div style="font-size:8px;color:#64748b">en 5 años</div></div>
        <div style="text-align:center;min-width:24mm"><div style="font-size:17px;font-weight:800;color:var(--hdv-navy)">{{ $pc($pv['bj1']) }}</div><div style="font-size:8px;color:#64748b">último año</div></div>
    </div>
    @endif

    @if($rep['comparables'])
    <div class="lbl" style="margin-bottom:2mm">Con qué lo comparamos</div>
    <p style="font-size:9.5px;color:#64748b;margin-bottom:3mm">Los inmuebles más parecidos al tuyo en venta hoy, verificados uno por uno por el Observatorio de Precios de {{ $siteName }}. Cada uno se ajusta a las características de tu inmueble (homologación); el detalle está en el anexo.</p>
    <table class="tabla">
        <tr><th>Colonia</th><th class="r">m²</th><th class="r">Años</th><th>Rec · Baños · Caj</th><th class="r">Precio publicado</th><th class="r">$/m²</th><th class="r">$/m² ajustado a tu inmueble</th></tr>
        @foreach($rep['comparables'] as $c)
        <tr>
            <td>@if($c['propio'])<strong>Venta cerrada {{ $siteName }}</strong>@if(! empty($c['actualizado_shf']))<br><span style="font-size:8px;color:#64748b">llevada a hoy: {{ $c['actualizado_shf'] >= 0 ? '+' : '' }}{{ number_format($c['actualizado_shf'], 1) }}% (SHF)</span>@endif @else{{ $c['colonia'] ?: 'Benito Juárez' }}@endif</td>
            <td class="r">{{ number_format($c['m2']) }}</td><td class="r">{{ $c['edad'] ?? '—' }}</td>
            <td>{{ $c['recamaras'] ?? '—' }} · {{ $c['banos'] ?? '—' }} · {{ $c['estac'] ?? '—' }}</td>
            <td class="r">{{ $fmt($c['precio']) }}</td><td class="r">{{ $fmt($c['pm2']) }}</td>
            <td class="r h">{{ $fmt($c['pm2_homologado']) }}</td>
        </tr>
        @endforeach
    </table>
    @if($rep['resumenComps'])
    @php $rc = $rep['resumenComps']; @endphp
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:3mm" class="nb">
        <div class="card suave"><div class="lbl">Publicados</div><div style="font-size:10px;margin-top:3px">mín {{ $fmt($rc['directos']['min'] ?? 0) }} · prom <b>{{ $fmt($rc['directos']['promedio'] ?? 0) }}</b> · máx {{ $fmt($rc['directos']['max'] ?? 0) }} /m²</div></div>
        <div class="card" style="background:#eff6ff;border-color:#dbeafe"><div class="lbl" style="color:#1d4ed8">Ajustados a tu inmueble</div><div style="font-size:10px;margin-top:3px">mín {{ $fmt($rc['homologados']['min'] ?? 0) }} · prom <b>{{ $fmt($rc['homologados']['promedio'] ?? 0) }}</b> · máx {{ $fmt($rc['homologados']['max'] ?? 0) }} /m²</div></div>
    </div>
    @endif
    @endif
</div>
@endif

{{-- ══ 05 · ESTRATEGIA DE PRECIO ═════════════════════════════════════════════ --}}
@if($rep['precios'])
<div class="sec">
    <div class="sec-hd"><span class="sec-n">{{ $sec->next() }}</span><span class="sec-t">Tres maneras de salir al mercado</span></div>
    <p class="sec-s">El precio de publicación deja el margen de negociación normal de la zona. Los plazos son estimados y dependen de la demanda del momento.</p>
    <div class="tres nb" style="margin-top:2mm">
        @foreach($rep['precios'] as $op)
        <div class="op {{ ! empty($op['recomendado']) ? 'rec' : '' }}">
            @if(! empty($op['recomendado']))<span class="badge">Recomendado</span>@endif
            <div class="t">{{ $op['titulo'] }}</div>
            <div class="p">{{ $fmt($op['publicar']) }}</div>
            <div class="c">Cierre esperado ~{{ $fmt($op['cierre']) }} · {{ $op['plazo'] }}</div>
            <div class="d">{{ $op['texto'] }}</div>
        </div>
        @endforeach
    </div>

    @if($rep['renta'] || $rep['neto'])
    <div style="display:grid;grid-template-columns:{{ $rep['renta'] && $rep['neto'] ? '1fr 1fr' : '1fr' }};gap:8px;margin-top:4mm" class="nb">
        @if($rep['renta'])
        @php $re = $rep['renta']; @endphp
        <div class="card">
            <div class="lbl">¿Vender o rentar?</div>
            <div style="font-size:9.5px;color:#64748b;margin-top:4px">Si lo rentas, la renta de mercado sería de aproximadamente</div>
            <div style="font-size:20px;font-weight:800;color:var(--hdv-navy);letter-spacing:-.4px">{{ $fmt($re['mensual']) }} <span style="font-size:10px;color:#64748b;font-weight:600">al mes</span></div>
            <div style="font-size:8.5px;color:#64748b">rango {{ $fmt($re['bajo']) }} – {{ $fmt($re['alto']) }}{{ $re['real'] ? ' · ' . $re['n'] . ' anuncios de renta' : ' · estimado' }}</div>
            <div style="margin-top:8px;display:inline-block;background:#eff6ff;color:#1d4ed8;font-weight:800;font-size:10px;padding:4px 10px;border-radius:99px">Rendimiento bruto {{ $re['rendimiento'] }}% anual</div>
            <div style="font-size:8.5px;color:#64748b;margin-top:6px;line-height:1.5">Antes de predial, mantenimiento, meses sin inquilino e impuestos. En {{ $siteName }} también administramos rentas.</div>
        </div>
        @endif
        @if($rep['neto'])
        @php $ne = $rep['neto']; @endphp
        <div class="card">
            <div class="lbl">Lo que te quedaría en mano (estimado)</div>
            <div style="margin-top:6px">
                <div class="linea"><span>Precio de venta (valor estimado)</span><span>{{ $fmt($ne['precio']) }}</span></div>
                <div class="linea"><span>Comisión {{ (int) (\App\Support\OpinionValorReporte::COMISION * 100) }}% <span style="color:#94a3b8;font-size:8px">(más IVA si requieres factura)</span></span><span style="color:#b91c1c">−{{ $fmt($ne['comision']) }}</span></div>
                <div class="linea tot"><span>Antes de ISR y gastos del vendedor</span><span>{{ $fmt($ne['antes_isr']) }}</span></div>
            </div>
            <div style="font-size:8.3px;color:#475569;margin-top:6px;line-height:1.5">
                <b>ISR:</b> si es tu casa habitación, la venta está exenta hasta {{ number_format(\App\Support\OpinionValorReporte::EXENCION_UDIS) }} UDIS, siempre que no hayas usado esa exención en los 3 años anteriores. Si no aplica, se paga sobre la ganancia (precio menos costo actualizado y mejoras).
                <b>Gastos del vendedor:</b> cancelación de hipoteca si la hay, y predial y agua al corriente. El notario hace el cálculo definitivo.
            </div>
        </div>
        @endif
    </div>
    @endif
</div>
@endif

{{-- ══ 06 · LECTURA DEL MERCADO ══════════════════════════════════════════════ --}}
<div class="sec">
    <div class="sec-hd"><span class="sec-n">{{ $sec->next() }}</span><span class="sec-t">Nuestra lectura</span></div>
    @if(!empty($n['market_context']) || !empty($n['recommendation']))
        @if(!empty($n['market_context']))<p class="lead">{{ $n['market_context'] }}</p>@endif

        @if(!empty($n['property_strengths']) || !empty($n['property_risks']))
        <div style="display:grid;grid-template-columns:{{ !empty($n['property_strengths']) && !empty($n['property_risks']) ? '1fr 1fr' : '1fr' }};gap:8px;margin-top:4mm">
            @if(!empty($n['property_strengths']))<div class="fr v nb"><div class="lbl">✓ Fortalezas de tu inmueble</div><p>{{ $n['property_strengths'] }}</p></div>@endif
            @if(!empty($n['property_risks']))<div class="fr a nb"><div class="lbl">! A cuidar</div><p>{{ $n['property_risks'] }}</p></div>@endif
        </div>
        @endif

        @if(!empty($n['recommendation']))
        <div class="recom nb" style="margin-top:4mm"><div class="lbl" style="color:#1d4ed8">Nuestra recomendación</div><p>{{ $n['recommendation'] }}</p></div>
        @endif

        @if(!empty($n['key_factors']) && is_array($n['key_factors']))
        <div class="nb" style="margin-top:4mm"><div class="lbl">Factores clave</div>
            <div class="kf">@foreach($n['key_factors'] as $f)<div>{{ $f }}</div>@endforeach</div>
        </div>
        @endif
    @else
        <div class="recom nb"><div class="lbl" style="color:#1d4ed8">Nuestra recomendación</div><p>
            @switch($valuation->diagnosis)
            @case('on_market') Tu inmueble está en línea con el mercado de {{ $colonia }}. El precio de salida de {{ $fmt($sug) }} equilibra rapidez de venta y valor obtenido. Recomendamos empezar con este precio y revisar la respuesta del mercado en las primeras tres semanas. @break
            @case('opportunity') Tu inmueble tiene características de oportunidad frente al mercado activo. Con un precio de {{ $fmt($sug) }} se puede aprovechar esa ventaja con alta probabilidad de cierre en el corto plazo. @break
            @case('above_market') Tu inmueble se posiciona por encima del promedio de la zona. Recomendamos empezar en {{ $fmt($sug) }} con un margen de negociación del 3–5% y ajustar según la respuesta de las primeras tres semanas. @break
            @default Recomendamos complementar este análisis con recorridos comparativos en {{ $colonia }} para afinar el precio de salida.
            @endswitch
        </p></div>
    @endif
</div>

{{-- ══ 07 · USO DE SUELO Y CATASTRO ══════════════════════════════════════════ --}}
@if($conSeduvi)
@php
    $sf = $sdPdf['ficha']; $su = $sdPdf['unidad'] ?? null;
    $fmtM2 = fn ($v, $d = 0) => $v !== null && $v !== '' ? number_format((float) $v, $d) . ' m²' : '—';
    $sedCells = [
        ['Zonificación', $sf['niveles'] !== null ? 'H ' . $sf['niveles'] . '/' . ($sf['area_libre'] ?? '—') : '—'],
        ['Uso de suelo', $sf['uso'] ?: '—'],
        ['Niveles permitidos', $sf['niveles'] ?? '—'],
        ['Área libre mínima', $sf['area_libre'] !== null ? $sf['area_libre'] . '%' : '—'],
        ['Terreno', $fmtM2($sf['terreno'])],
        ['Desplante permitido', $fmtM2($sf['desplante'])],
        ['Construcción máxima (est.)', $fmtM2($sf['construible'])],
        ['Viviendas máximas', $sf['viviendas'] ?? '—'],
        ['Cuentas prediales', $sf['cuentas'] . ($sf['es_condominio'] ? ' (condominio)' : '')],
        ['Construcción registrada', $fmtM2($sf['construccion_total'])],
        ['Año de construcción', $sf['anio'] ?? '—'],
        ['Valor unitario de suelo', $sf['valor_unitario_suelo'] ? '$' . number_format($sf['valor_unitario_suelo'], 0) . '/m²' : '—'],
    ];
    if ($sf['es_condominio']) {
        array_push($sedCells,
            ['Unidad valuada', $su['interior'] ?? '—'],
            ['Construcción de la unidad', $su ? $fmtM2($su['construccion'], 2) : '—'],
            ['Indiviso de terreno', $su ? $fmtM2($su['terreno'], 2) : '—'],
            ['Unidad típica del edificio', $fmtM2($sf['mediana_depto'])]);
    }
@endphp
<div class="sec nb">
    <div class="sec-hd"><span class="sec-n">{{ $sec->next() }}</span><span class="sec-t">Uso de suelo y catastro</span></div>
    <p class="sec-s">{{ $sf['direccion'] }} · {{ $sf['colonia'] }}{{ $sf['cp'] ? ' · C.P. ' . $sf['cp'] : '' }} — zonificación oficial (antes SEDUVI) y catastro 2021.</p>
    <div class="chars">
        @foreach($sedCells as $c)<div class="card suave nb"><span class="lbl">{{ $c[0] }}</span><b>{{ $c[1] }}</b></div>@endforeach
    </div>
    <div class="card nb" style="margin-top:3mm;font-size:9px;color:#475569;line-height:1.6">
        <b style="color:var(--hdv-navy)">Cómo leer estos datos.</b>
        La zonificación «H {{ $sf['niveles'] ?? 'n' }}/{{ $sf['area_libre'] ?? 'a' }}» indica uso {{ strtolower($sf['uso'] ?? 'habitacional') }}, hasta {{ $sf['niveles'] ?? 'n' }} niveles y {{ $sf['area_libre'] ?? 'a' }}% del terreno libre de construcción.
        La construcción máxima es una estimación (terreno × (1 − área libre) × niveles) y no considera normas de ordenación particulares.
        Los datos catastrales corresponden al padrón 2021 y pueden no reflejar ampliaciones o modificaciones posteriores; el valor unitario de suelo es fiscal y no representa valor comercial.
    </div>
</div>
@endif

{{-- ══ CIERRE ════════════════════════════════════════════════════════════════ --}}
<div class="sec nb">
    <div class="cierre">
        <div><div class="lbl">Siguiente paso</div><h3>Revisemos juntos tu opinión de valor y la estrategia de salida.</h3><p>Vigente 90 días, hasta el {{ $validity }}.</p></div>
        <div><div class="lbl">Tu asesor</div><b>{{ $asesor['nombre'] }}</b></div>
        <div><div class="lbl">WhatsApp</div><b>{{ $asesor['tel'] ?: '—' }}</b></div>
        <div><div class="lbl">Correo</div><b style="font-size:9.5px;word-break:break-all">{{ $asesor['email'] ?: $siteUrl }}</b></div>
    </div>
</div>

{{-- ══ ANEXO ═════════════════════════════════════════════════════════════════ --}}
@include('admin.valuations._pdf_anexo')

</body>
</html>
