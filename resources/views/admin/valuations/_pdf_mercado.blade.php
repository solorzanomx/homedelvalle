{{-- Opinión de Valor · Fase 2 (2026-12-02): páginas "Tu inmueble en su mercado" y "Estrategia de precio".
     Datos de App\Support\OpinionValorReporte (calculados; nada redactado por IA). Variables del PDF padre:
     $rep, $folio, $siteName, $siteUrl, $logoSrc, $logoSrcLight, $totalPaginas, $pg (contador de página). --}}
@php
    $fmt = fn ($x) => '$' . number_format((float) $x);
    $hd = function ($tag) use ($logoSrcLight, $logoSrc, $siteName, $folio) {
        $logo = $logoSrcLight ?: $logoSrc;
        return '<div class="doc-hd"><div class="doc-hd-logo">' . ($logo ? '<img src="' . $logo . '" alt="' . e($siteName) . '">' : '<div class="doc-hd-logo-txt">Home del Valle</div>')
            . '</div><div class="doc-hd-right"><div class="doc-hd-tag">' . e($tag) . '</div><div class="doc-hd-folio">' . e($folio) . '</div></div></div>';
    };
    $th = 'font-size:7.5px;text-transform:uppercase;letter-spacing:.8px;color:#64748B;font-weight:700;padding:5px 6px;text-align:left;border-bottom:1.5px solid #CBD5E1;';
    $td = 'font-size:9.5px;padding:5px 6px;border-bottom:1px solid #E2E8F0;color:#1E293B;';
    $box = 'border:1px solid #E2E8F0;border-radius:10px;padding:12px 14px;';
@endphp

@if($rep['posicion'] || $rep['comparables'])
<div class="page page-break">
    {!! $hd('Tu inmueble en su mercado · Confidencial') !!}
    <div class="p3-inner">

        @if($rep['posicion'])
        @php
            $po = $rep['posicion'];
            $lo = $po['p10'] * 0.95; $hi = $po['p90'] * 1.05; $span = max(1, $hi - $lo);
            $x = fn ($v) => max(2, min(98, round(($v - $lo) / $span * 100, 1)));
        @endphp
        <div class="sec-lbl">Dónde queda tu inmueble en su colonia</div>
        <p style="font-size:12px;color:#0F172A;font-weight:700;margin:4px 0 2px;">{{ $po['frase'] }}.</p>
        <p style="font-size:9.5px;color:#64748B;margin:0 0 14px;">Comparado con {{ $po['n'] }} inmuebles de su misma antigüedad en venta hoy en {{ $po['donde'] }}, en precio de cierre estimado por m².</p>
        <div style="position:relative;height:58px;margin:0 6px 18px;">
            <div style="position:absolute;top:24px;left:0;right:0;height:8px;background:#E2E8F0;border-radius:4px;"></div>
            <div style="position:absolute;top:24px;left:{{ $x($po['p25']) }}%;width:{{ $x($po['p75']) - $x($po['p25']) }}%;height:8px;background:#BFDBFE;border-radius:4px;"></div>
            <div style="position:absolute;top:18px;left:{{ $x($po['p50']) }}%;width:2px;height:20px;background:#64748B;"></div>
            <div style="position:absolute;top:4px;left:{{ $x($po['p50']) }}%;transform:translateX(-50%);font-size:8px;color:#64748B;white-space:nowrap;">mediana {{ $fmt($po['p50']) }}</div>
            <div style="position:absolute;top:19px;left:{{ $x($po['pm2']) }}%;transform:translateX(-50%);width:18px;height:18px;border-radius:50%;background:var(--hdv-accent);border:3px solid #fff;box-shadow:0 0 0 1.5px var(--hdv-accent);"></div>
            <div style="position:absolute;top:42px;left:{{ $x($po['pm2']) }}%;transform:translateX(-50%);font-size:9px;font-weight:700;color:var(--hdv-accent);white-space:nowrap;">Tu inmueble {{ $fmt($po['pm2']) }}/m²</div>
            <div style="position:absolute;top:42px;left:0;font-size:8px;color:#94A3B8;">{{ $fmt($po['p10']) }}</div>
            <div style="position:absolute;top:42px;right:0;font-size:8px;color:#94A3B8;">{{ $fmt($po['p90']) }}</div>
        </div>
        <p style="font-size:8.5px;color:#94A3B8;margin:0 0 18px;">Franja azul: la mitad central del mercado (del 25% al 75%). Extremos: 10% más accesible y 10% más caro.</p>
        @endif

        @if($rep['comparables'])
        <div class="sec-lbl">Con qué lo comparamos</div>
        <p style="font-size:9.5px;color:#64748B;margin:2px 0 8px;">
            Los inmuebles más parecidos al tuyo (superficie, antigüedad, recámaras y cajones) en venta hoy, comprobados por el Observatorio de Precios de {{ $siteName }}.
            Cada uno se ajusta a las características de tu inmueble (homologación); el detalle está en el anexo.
        </p>
        <table style="width:100%;border-collapse:collapse;">
            <tr><th style="{{ $th }}">Colonia</th><th style="{{ $th }}">m²</th><th style="{{ $th }}">Años</th><th style="{{ $th }}">Rec · Baños · Caj</th><th style="{{ $th }}text-align:right;">Precio publicado</th><th style="{{ $th }}text-align:right;">$/m² publicado</th><th style="{{ $th }}text-align:right;">$/m² ajustado a tu inmueble</th></tr>
            @foreach($rep['comparables'] as $c)
            <tr>
                <td style="{{ $td }}">@if($c['propio'])<strong>Venta cerrada {{ $siteName }}</strong>@elseif($c['url'])<a href="{{ $c['url'] }}" style="color:#1E293B;text-decoration:none;">{{ $c['colonia'] ?: 'Benito Juárez' }} ↗</a>@else{{ $c['colonia'] ?: 'Benito Juárez' }}@endif</td>
                <td style="{{ $td }}">{{ number_format($c['m2']) }}</td>
                <td style="{{ $td }}">{{ $c['edad'] ?? '—' }}</td>
                <td style="{{ $td }}">{{ $c['recamaras'] ?? '—' }} · {{ $c['banos'] ?? '—' }} · {{ $c['estac'] ?? '—' }}</td>
                <td style="{{ $td }}text-align:right;">{{ $fmt($c['precio']) }}</td>
                <td style="{{ $td }}text-align:right;">{{ $fmt($c['pm2']) }}</td>
                <td style="{{ $td }}text-align:right;font-weight:700;">{{ $fmt($c['pm2_homologado']) }}</td>
            </tr>
            @endforeach
        </table>
        @if($rep['resumenComps'])
        @php $rc = $rep['resumenComps']; @endphp
        <div style="display:flex;gap:10px;margin-top:12px;">
            <div style="{{ $box }}flex:1;"><div style="font-size:7.5px;text-transform:uppercase;letter-spacing:1px;color:#64748B;font-weight:700;">Publicados (directos)</div>
                <div style="font-size:10px;margin-top:4px;">mín {{ $fmt($rc['directos']['min'] ?? 0) }} · prom <strong>{{ $fmt($rc['directos']['promedio'] ?? 0) }}</strong> · máx {{ $fmt($rc['directos']['max'] ?? 0) }} /m²</div></div>
            <div style="{{ $box }}flex:1;background:#F8FAFC;"><div style="font-size:7.5px;text-transform:uppercase;letter-spacing:1px;color:#64748B;font-weight:700;">Ajustados a tu inmueble (homologados)</div>
                <div style="font-size:10px;margin-top:4px;">mín {{ $fmt($rc['homologados']['min'] ?? 0) }} · prom <strong>{{ $fmt($rc['homologados']['promedio'] ?? 0) }}</strong> · máx {{ $fmt($rc['homologados']['max'] ?? 0) }} /m²</div></div>
        </div>
        @endif
        @endif

    </div>
    <div class="p3-footer"><div class="doc-ft" style="border-top:1px solid #E2E8F0;">
        <span><strong>{{ $siteName }}</strong> — {{ $siteUrl }}</span><span>{{ $folio }} · Página {{ $pgc->next() }} de {{ $totalPaginas }} · Confidencial</span>
    </div></div>
</div>
@endif

@if($rep['precios'])
<div class="page page-break">
    {!! $hd('Estrategia de precio · Confidencial') !!}
    <div class="p3-inner">
        <div class="sec-lbl">Tres maneras de salir al mercado</div>
        <p style="font-size:9.5px;color:#64748B;margin:2px 0 10px;">El precio de publicación deja el margen de negociación normal de la zona. Los plazos son estimados y dependen de la demanda del momento.</p>
        <div style="display:flex;gap:10px;margin-bottom:20px;">
            @foreach($rep['precios'] as $op)
            <div style="{{ $box }}flex:1;{{ ! empty($op['recomendado']) ? 'border:2px solid var(--hdv-accent);background:#EFF6FF;' : '' }}">
                <div style="font-size:8px;text-transform:uppercase;letter-spacing:1px;font-weight:700;color:{{ ! empty($op['recomendado']) ? 'var(--hdv-accent)' : '#64748B' }};">{{ $op['titulo'] }}{{ ! empty($op['recomendado']) ? ' · recomendado' : '' }}</div>
                <div style="font-size:8.5px;color:#64748B;margin-top:6px;">Publicar en</div>
                <div style="font-size:17px;font-weight:800;color:#0F172A;">{{ $fmt($op['publicar']) }}</div>
                <div style="font-size:8.5px;color:#64748B;margin-top:4px;">Cierre esperado ~{{ $fmt($op['cierre']) }} · {{ $op['plazo'] }}</div>
                <div style="font-size:8.5px;color:#334155;margin-top:6px;line-height:1.45;">{{ $op['texto'] }}</div>
            </div>
            @endforeach
        </div>

        <div style="display:flex;gap:12px;">
            @if($rep['renta'])
            @php $re = $rep['renta']; @endphp
            <div style="{{ $box }}flex:1;">
                <div class="sec-lbl" style="margin-top:0;">¿Vender o rentar?</div>
                <div style="font-size:9px;color:#64748B;">Si lo rentas, la renta de mercado sería de aproximadamente</div>
                <div style="font-size:16px;font-weight:800;color:#0F172A;margin:2px 0;">{{ $fmt($re['mensual']) }} al mes</div>
                <div style="font-size:8.5px;color:#64748B;">rango {{ $fmt($re['bajo']) }} – {{ $fmt($re['alto']) }}{{ $re['real'] ? ' · ' . $re['n'] . ' anuncios de renta' : ' · estimado' }}</div>
                <div style="font-size:10px;margin-top:8px;">Rendimiento bruto: <strong>{{ $re['rendimiento'] }}% anual</strong> sobre el valor estimado.</div>
                <div style="font-size:8.5px;color:#64748B;margin-top:4px;line-height:1.45;">Antes de predial, mantenimiento, meses sin inquilino e impuestos. En {{ $siteName }} también administramos rentas.</div>
            </div>
            @endif
            @if($rep['neto'])
            @php $ne = $rep['neto']; @endphp
            <div style="{{ $box }}flex:1;">
                <div class="sec-lbl" style="margin-top:0;">Lo que te quedaría en mano (estimado)</div>
                <table style="width:100%;border-collapse:collapse;margin-top:4px;">
                    <tr><td style="font-size:9.5px;padding:3px 0;">Precio de venta (valor estimado)</td><td style="font-size:9.5px;text-align:right;">{{ $fmt($ne['precio']) }}</td></tr>
                    <tr><td style="font-size:9.5px;padding:3px 0;">Comisión {{ (int) (\App\Support\OpinionValorReporte::COMISION * 100) }}%<span style="color:#64748B;font-size:8px;"> (más IVA si requieres factura)</span></td><td style="font-size:9.5px;text-align:right;color:#B91C1C;">−{{ $fmt($ne['comision']) }}</td></tr>
                    <tr><td style="font-size:10.5px;padding:5px 0;font-weight:800;border-top:1px solid #CBD5E1;">Antes de ISR y gastos del vendedor</td><td style="font-size:10.5px;text-align:right;font-weight:800;border-top:1px solid #CBD5E1;">{{ $fmt($ne['antes_isr']) }}</td></tr>
                </table>
                <div style="font-size:8.5px;color:#334155;margin-top:6px;line-height:1.5;">
                    <strong>ISR:</strong> si es tu casa habitación, la venta está exenta hasta {{ number_format(\App\Support\OpinionValorReporte::EXENCION_UDIS) }} UDIS, siempre que no hayas usado esa exención en los 3 años anteriores. Si no aplica, se paga sobre la ganancia (precio menos costo actualizado y mejoras).
                    <strong>Gastos del vendedor:</strong> cancelación de hipoteca si la hay, y predial y agua al corriente. El notario hace el cálculo definitivo.
                </div>
            </div>
            @endif
        </div>
    </div>
    <div class="p3-footer"><div class="doc-ft" style="border-top:1px solid #E2E8F0;">
        <span><strong>{{ $siteName }}</strong> — {{ $siteUrl }}</span><span>{{ $folio }} · Página {{ $pgc->next() }} de {{ $totalPaginas }} · Confidencial</span>
    </div>
    <div class="doc-ft-legal">Estimaciones con fines de orientación comercial; no constituyen asesoría fiscal. Confirma el cálculo del ISR con tu notario.</div></div>
</div>
@endif
