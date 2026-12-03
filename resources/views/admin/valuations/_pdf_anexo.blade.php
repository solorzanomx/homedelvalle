{{-- Anexo de la Opinión de Valor (Fase 2, 2026-12-02): homologación por comparable (método SHF) y alcance. --}}
@php
    $bmA = $valuation->base_meta ?? [];
    $filas = collect($bmA['homologacion'] ?? []);
    $th = 'font-size:7px;text-transform:uppercase;letter-spacing:.6px;color:#64748B;font-weight:700;padding:4px 4px;text-align:right;border-bottom:1.5px solid #CBD5E1;';
    $td = 'font-size:8.5px;padding:4px 4px;border-bottom:1px solid #E2E8F0;text-align:right;';
    $cal = $bmA['calibracion'] ?? [];
@endphp
<div class="page">
    <div class="doc-hd">
        <div class="doc-hd-logo">@if($logoSrcLight)<img src="{{ $logoSrcLight }}" alt="{{ $siteName }}">@elseif($logoSrc)<img src="{{ $logoSrc }}" alt="{{ $siteName }}">@else<div class="doc-hd-logo-txt">Home del Valle</div>@endif</div>
        <div class="doc-hd-right"><div class="doc-hd-tag">Anexo técnico · Confidencial</div><div class="doc-hd-folio">{{ $folio }}</div></div>
    </div>
    <div class="p3-inner">
        @if($filas->isNotEmpty())
        <div class="sec-lbl">Anexo · Homologación de comparables</div>
        <p style="font-size:8.5px;color:#64748B;margin:2px 0 8px;line-height:1.5;">
            Enfoque comparativo de mercado con homologación, conforme a la metodología de las reglas de la Sociedad Hipotecaria Federal:
            cada comparable se ajusta a las características del inmueble con factores de negociación, ubicación, superficie, edad, cajones y baños;
            el factor resultante es el producto de todos. Se usan los que quedan entre 0.80 y 1.20 (mínimo 6) y se promedian dando más peso a los más parecidos.
            @if(! empty($bmA['ajuste_tipo']['factor']))
                Por no haber suficientes casas en condominio comparables en su zona, se comparó contra casas solas y el resultado se ajustó por el factor de condominio medido en el mercado de Benito Juárez (×{{ number_format($bmA['ajuste_tipo']['factor'], 2) }}).
            @elseif(($bmA['grupo'] ?? null) === 'casas en condominio')
                Comparada contra casas en condominio de su zona.
            @endif
        </p>
        <table style="width:100%;border-collapse:collapse;">
            <tr><th style="{{ $th }}text-align:left;">#</th><th style="{{ $th }}">m²</th><th style="{{ $th }}">Años</th><th style="{{ $th }}">$/m² oferta</th><th style="{{ $th }}">Negoc.</th><th style="{{ $th }}">Ubic.</th><th style="{{ $th }}">Sup.</th><th style="{{ $th }}">Edad</th><th style="{{ $th }}">Cajones</th><th style="{{ $th }}">Baños</th><th style="{{ $th }}">F. result.</th><th style="{{ $th }}">$/m² homologado</th></tr>
            @foreach($filas as $i => $c)
            <tr style="{{ $c['dentro'] ? '' : 'color:#94A3B8;' }}">
                <td style="{{ $td }}text-align:left;">{{ $i + 1 }}{{ $c['dentro'] ? '' : ' (no usado)' }}</td>
                <td style="{{ $td }}">{{ number_format($c['m2']) }}</td><td style="{{ $td }}">{{ $c['edad'] ?? '—' }}</td>
                <td style="{{ $td }}">${{ number_format($c['pm2']) }}</td>
                @foreach(['negociacion','ubicacion','superficie','edad','cajones','banos'] as $fk)<td style="{{ $td }}">{{ number_format($c['factores'][$fk] ?? 1, 3) }}</td>@endforeach
                <td style="{{ $td }}font-weight:700;">{{ number_format($c['fre'], 3) }}</td>
                <td style="{{ $td }}font-weight:700;">${{ number_format($c['pm2_homologado']) }}</td>
            </tr>
            @endforeach
        </table>
        <p style="font-size:8px;color:#64748B;margin:0 0 14px;line-height:1.5;">
            Valores directos: mín ${{ number_format($bmA['directos']['min'] ?? 0) }}, promedio ${{ number_format($bmA['directos']['promedio'] ?? 0) }}, máx ${{ number_format($bmA['directos']['max'] ?? 0) }}/m².
            Homologados: mín ${{ number_format($bmA['homologados']['min'] ?? 0) }}, promedio ${{ number_format($bmA['homologados']['promedio'] ?? 0) }}, máx ${{ number_format($bmA['homologados']['max'] ?? 0) }}/m².
            Dispersión {{ isset($bmA['cv']) ? round($bmA['cv'] * 100) . '%' : '—' }}.
            Factores medidos en {{ number_format($cal['n'] ?? 0) }} anuncios de la zona: antigüedad {{ ! empty($cal['curva_medida']) ? 'con la curva de precios por edad de la zona' : 'con el método Ross-Heidecke (vida útil 70 años, sobre la construcción)' }};
            superficie con exponente {{ $cal['b'] ?? '—' }}; ubicación con la diferencia de precio de cada colonia contra su zona; negociación {{ (int) (\App\Services\Market\PrecioMercado::NEGOCIACION * 100) }}%.
        </p>
        @endif

        <div class="sec-lbl">Alcance de este documento</div>
        <p style="font-size:8.5px;color:#334155;margin:2px 0 0;line-height:1.6;">
            Esta es una <strong>opinión de valor</strong> elaborada por {{ $siteName }} con metodología de homologación de comparables y datos del Observatorio de Precios
            (monitoreo continuo de la oferta publicada en Benito Juárez, verificada inmueble por inmueble, sin repetidos ni valores atípicos). Refleja el valor de mercado estimado a la fecha
            y está vigente 90 días. <strong>No sustituye un avalúo</strong> firmado por perito valuador con cédula, necesario para crédito hipotecario,
            trámites fiscales o notariales. La superficie se toma de la información proporcionada; las áreas abiertas privadas se ponderan al 50%.
            Metodología del Observatorio: homedelvalle.mx/precios/metodologia.
        </p>
    </div>
    <div class="p3-footer"><div class="doc-ft" style="border-top:1px solid #E2E8F0;">
        <span><strong>{{ $siteName }}</strong> — {{ $siteUrl }}</span><span>{{ $folio }} · Página {{ $pgc->next() }} de {{ $totalPaginas }} · Confidencial</span>
    </div></div>
</div>
