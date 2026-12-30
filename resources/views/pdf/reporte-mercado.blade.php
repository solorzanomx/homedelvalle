@php include(resource_path('views/pdf/_brand_data.php')); @endphp
{{-- Reporte trimestral del Observatorio (2026-12-02). Solo precios publicados de anuncios reales. --}}
@php
    $T = \App\Support\ObservatorioResumen::TIPOS;
    $E = ['new' => 'Nuevo', 'mid' => 'Seminuevo', 'old' => 'Antiguo'];
    $m = fn ($s) => $s ? '$' . number_format((float) $s->price_m2_avg) : '—';
    $corte = $cifras['corte'] ? $cifras['corte']->translatedFormat('j \d\e F \d\e Y') : now()->translatedFormat('F Y');
@endphp
<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8">
<style>
{!! $brandCssVars !!}
@if($brandFontB64)@font-face { font-family: 'Inter'; src: url(data:font/woff2;base64,{{ $brandFontB64 }}) format('woff2'); }@endif
* { box-sizing: border-box; }
body { margin: 0; font-family: 'Inter', Arial, sans-serif; color: #1e293b; font-size: 11px; }
.pagina { width: 816px; min-height: 1056px; padding: 56px 60px; page-break-after: always; position: relative; }
.pagina:last-child { page-break-after: auto; }
.portada { background: var(--hdv-navy); color: #fff; display: flex; flex-direction: column; justify-content: space-between; }
.kicker { font-size: 10px; letter-spacing: 2px; text-transform: uppercase; opacity: .6; }
h1 { font-size: 38px; line-height: 1.1; margin: 10px 0 8px; }
h2 { font-size: 17px; color: var(--hdv-navy); margin: 0 0 4px; }
.sub { font-size: 11px; color: #64748b; margin: 0 0 14px; }
.cifras { display: flex; gap: 14px; margin-top: 30px; }
.cifra { flex: 1; border: 1px solid rgba(255,255,255,.25); border-radius: 10px; padding: 14px; }
.cifra b { display: block; font-size: 24px; }
.cifra span { font-size: 10px; opacity: .75; }
.destacados { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin: 14px 0 22px; }
.dest { background: #f1f5f9; border-radius: 10px; padding: 12px 14px; }
.dest b { font-size: 18px; color: var(--hdv-navy); display: block; }
.dest span { font-size: 10px; color: #475569; }
table { width: 100%; border-collapse: collapse; margin-bottom: 22px; }
th { background: var(--hdv-navy); color: #fff; font-size: 9.5px; text-transform: uppercase; letter-spacing: .4px; padding: 7px 8px; text-align: left; }
td { padding: 7px 8px; border-bottom: 1px solid #e2e8f0; font-size: 10.5px; }
td.num { text-align: right; font-variant-numeric: tabular-nums; }
.n { color: #94a3b8; font-size: 8.5px; display: block; }
.nota { font-size: 9.5px; color: #64748b; line-height: 1.55; }
.pie { position: absolute; bottom: 26px; left: 60px; right: 60px; font-size: 8.5px; color: #94a3b8; display: flex; justify-content: space-between; border-top: 1px solid #e2e8f0; padding-top: 8px; }
</style></head><body>

{{-- Portada --}}
<div class="pagina portada">
    <div>
        @if($brandLogoSrcLight)<img src="{{ $brandLogoSrcLight }}" style="height:38px;">@else<div style="font-weight:700;letter-spacing:1px;">HOME DEL VALLE</div>@endif
    </div>
    <div>
        <div class="kicker">Observatorio de Precios · {{ $trimestre }}</div>
        <h1>Mercado Inmobiliario<br>Benito Juárez</h1>
        <div style="font-size:14px;opacity:.8;">Precio por m² de oferta por zona, tipo de inmueble y antigüedad</div>
        <div class="cifras">
            <div class="cifra"><b>{{ number_format($cifras['anuncios']) }}</b><span>anuncios vigentes analizados</span></div>
            <div class="cifra"><b>{{ $cifras['colonias'] }}</b><span>colonias con anuncios</span></div>
            <div class="cifra"><b>{{ $cifras['casillas_publicadas'] }}</b><span>precios publicados con anuncios reales</span></div>
        </div>
    </div>
    <div style="font-size:10px;opacity:.65;">Datos al {{ $corte }} · Observatorio de Precios de Home del Valle · homedelvalle.mx/precios</div>
</div>

{{-- Resumen y venta --}}
<div class="pagina">
    <h2>Lo más importante</h2>
    <p class="sub">Calculado con los precios publicados del Observatorio, sin estimaciones.</p>
    <div class="destacados">
        @if($mayor)<div class="dest"><b>{{ $mayor['zona'] }}</b><span>m² más alto en depto {{ mb_strtolower($E[$edadRef]) }}: ${{ number_format($mayor['precio']) }}/m²</span></div>@endif
        @if($menor && $menor !== $mayor)<div class="dest"><b>{{ $menor['zona'] }}</b><span>m² más accesible en depto {{ mb_strtolower($E[$edadRef]) }}: ${{ number_format($menor['precio']) }}/m²</span></div>@endif
        @if($primaNuevo !== null)<div class="dest"><b>+{{ $primaNuevo }}%</b><span>lo que cuesta de más un depto nuevo contra uno antiguo en la misma zona (mediana)</span></div>@endif
        @if($mejorRendimiento)<div class="dest"><b>{{ $mejorRendimiento['rendimiento']['pct'] }}% anual</b><span>rendimiento bruto de renta más alto: {{ $mejorRendimiento['zona']->name }} (depto)</span></div>@endif
    </div>

    <h2>Venta · precio por m² de construcción</h2>
    <p class="sub">Mediana de anuncios vigentes. Debajo, cuántos anuncios lo respaldan; en este reporte, solo casillas con {{ \App\Services\Market\ReporteMercadoService::MIN_REPORTE }} anuncios o más.</p>
    <table>
        <tr><th>Zona</th><th>Depto nuevo</th><th>Depto seminuevo</th><th>Depto antiguo</th><th>Casa seminuevo</th><th>Casa antigua</th></tr>
        @foreach($zonas as $z)
        <tr>
            <td><b>{{ $z['zona']->name }}</b></td>
            @foreach([['apartment','new'],['apartment','mid'],['apartment','old'],['house','mid'],['house','old']] as [$t,$e])
            @php $s = $z['venta'][$t][$e] ?? null; @endphp
            <td class="num">{{ $m($s) }}@if($s)<span class="n">{{ $s->sample_size }} anuncios</span>@endif</td>
            @endforeach
        </tr>
        @endforeach
    </table>
    @if($sinDatos)<p class="nota" style="margin-top:-12px;">Zonas todavía sin suficientes anuncios comprobados para publicar: {{ implode(', ', $sinDatos) }}.</p>@endif
    <div class="pie"><span>Observatorio de Precios de Home del Valle · {{ $trimestre }}</span><span>Precios de oferta, no avalúos · Metodología: homedelvalle.mx/precios/metodologia</span></div>
</div>

{{-- Renta, rendimiento, terrenos, metodología --}}
<div class="pagina">
    <h2>Renta · departamentos y locales</h2>
    <p class="sub">Mediana por m² al mes y, para departamentos, renta de un depto de 75 m².</p>
    <table>
        <tr><th>Zona</th><th>Depto seminuevo</th><th>Depto 75 m² / mes</th><th>Local / oficina {{ $edadLocal ? mb_strtolower($E[$edadLocal]) : '' }}</th><th>Rendimiento bruto</th></tr>
        @foreach($zonas as $z)
        @php $r = $z['renta']['apartment']['mid'] ?? $z['renta']['apartment']['old'] ?? $z['renta']['apartment']['new'] ?? null; $o = $edadLocal ? ($z['renta']['office'][$edadLocal] ?? null) : null; @endphp
        <tr>
            <td><b>{{ $z['zona']->name }}</b></td>
            <td class="num">{{ $r ? '$' . number_format((float) $r->price_m2_avg) . '/m²' : '—' }}@if($r)<span class="n">{{ $r->sample_size }} anuncios</span>@endif</td>
            <td class="num">{{ $r ? '$' . number_format(round($r->price_m2_avg * 75, -2)) : '—' }}</td>
            <td class="num">{{ $o ? '$' . number_format((float) $o->price_m2_avg) . '/m²' : '—' }}@if($o)<span class="n">{{ $o->sample_size }} anuncios</span>@endif</td>
            <td class="num">{{ $z['rendimiento'] ? $z['rendimiento']['pct'] . '%' : '—' }}</td>
        </tr>
        @endforeach
    </table>
    <p class="nota" style="margin-top:-12px;margin-bottom:20px;">Rendimiento bruto = renta anual ÷ precio de venta, ambos por m² y con la misma antigüedad. No descuenta predial, mantenimiento, vacancia ni impuestos.</p>

    @if(count($terrenos))
    <h2>Terrenos en venta · precio por m² de terreno</h2>
    <table>
        <tr><th>Zona</th><th>Mediana</th><th>Mitad central</th><th>Anuncios</th></tr>
        @foreach($terrenos as $z) @php $s = $z['venta']['land']['all']; @endphp
        <tr><td><b>{{ $z['zona']->name }}</b></td><td class="num">{{ $m($s) }}</td><td class="num">${{ number_format((float) $s->price_m2_low) }} – ${{ number_format((float) $s->price_m2_high) }}</td><td class="num">{{ $s->sample_size }}</td></tr>
        @endforeach
    </table>
    @endif

    @if(! empty($shf))
    {{-- Índice SHF (oficial, avalúos): Benito Juárez a 5 años junto al último año; nunca el nacional (2026-12-30) --}}
    <h2>Tendencia del valor · fuente oficial</h2>
    <p class="sub">Índice SHF de Precios de la Vivienda: se calcula con avalúos de créditos, o sea valor de cierre.</p>
    <div class="destacados">
        <div class="dest"><b>{{ $shf['bj5'] >= 0 ? '+' : '' }}{{ number_format($shf['bj5'], 1) }}%</b><span>Benito Juárez en cinco años{{ $shf['cdmx5'] !== null ? ' (Ciudad de México: ' . ($shf['cdmx5'] >= 0 ? '+' : '') . number_format($shf['cdmx5'], 1) . '%)' : '' }}</span></div>
        <div class="dest"><b>{{ $shf['bj1'] >= 0 ? '+' : '' }}{{ number_format($shf['bj1'], 1) }}%</b><span>Benito Juárez en el último año, al {{ $shf['periodo'] }}{{ $shf['cdmx1'] !== null ? ' (Ciudad de México: ' . ($shf['cdmx1'] >= 0 ? '+' : '') . number_format($shf['cdmx1'], 1) . '%)' : '' }}</span></div>
    </div>
    @endif

    <h2>Cómo se hizo</h2>
    <p class="nota">
        Monitoreo continuo de {{ $cifras['fuente'] }}, colonia por colonia, con la ficha de cada inmueble para su antigüedad
        (nuevo 0–5 años, seminuevo 6–20, antiguo más de 20). Se quitan repetidos (la misma propiedad en varios sitios), anuncios mal ubicados, remates,
        precios en dólares y valores atípicos. Se publica la mediana de los anuncios vigentes de los últimos {{ \App\Services\Market\ObservatorioV3::VENTANA_DIAS }} días;
        solo con {{ \App\Models\MarketZoneSnapshot::MIN_PUBLICAR }} anuncios o más, y cada cambio grande lo revisa un asesor antes de publicarse.
        Son precios de oferta: el precio de cierre suele ser menor. Metodología completa: homedelvalle.mx/precios/metodologia.
        @if(! empty($shf)) La tendencia del valor es el Índice SHF de Precios de la Vivienda de la Sociedad Hipotecaria Federal (datos abiertos, gob.mx). @endif
    </p>
    <p class="nota"><b>Cítanos:</b> «Fuente: Observatorio de Precios de Home del Valle, {{ $trimestre }}».</p>
    <div style="margin-top:22px;background:#eff6ff;border-radius:10px;padding:14px 16px;">
        <b style="color:var(--hdv-navy);font-size:12px;">¿Cuánto vale tu inmueble en Benito Juárez?</b>
        <p class="nota" style="margin:4px 0 0;">Te preparamos una opinión de valor gratuita con las características de tu inmueble. También conectamos predios con nuestra cartera de constructoras. homedelvalle.mx</p>
    </div>
    <div class="pie"><span>Observatorio de Precios de Home del Valle · {{ $trimestre }}</span><span>Datos al {{ $corte }}</span></div>
</div>
</body></html>
