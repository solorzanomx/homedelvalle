{{-- Anexo de la Opinión de Valor (Fase 2, 2026-12-02): homologación por comparable (método SHF) y alcance. --}}
@php
    $bmA = $valuation->base_meta ?? [];
    $filas = collect($bmA['homologacion'] ?? []);
    $th = 'text-align:right;';
    $td = 'text-align:right;font-variant-numeric:tabular-nums;';
    $cal = $bmA['calibracion'] ?? [];
@endphp
<div class="sec">
    <div class="sec-hd"><span class="sec-n">Anexo</span><span class="sec-t">Detalle técnico</span></div>
        @if($filas->isNotEmpty())
        <div class="lbl" style="margin-bottom:2mm">Homologación de comparables</div>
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
        <table class="tabla" style="font-size:8.5px">
            <tr><th style="{{ $th }}text-align:left;">#</th><th style="{{ $th }}">m²</th><th style="{{ $th }}">Años</th><th style="{{ $th }}">$/m² oferta</th><th style="{{ $th }}">Negoc.</th><th style="{{ $th }}">Ubic.</th><th style="{{ $th }}">Sup.</th><th style="{{ $th }}">Edad</th><th style="{{ $th }}">Cajones</th><th style="{{ $th }}">Baños</th><th style="{{ $th }}">F. result.</th><th style="{{ $th }}">$/m² homologado</th></tr>
            @foreach($filas as $i => $c)
            <tr style="{{ $c['dentro'] ? '' : 'color:#94A3B8;' }}">
                <td style="{{ $td }}text-align:left;">{{ $i + 1 }}{{ ! empty($c['actualizado_shf']) ? '*' : '' }}{{ $c['dentro'] ? '' : ' (no usado)' }}</td>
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
            @php $actShf = collect($filas)->filter(fn ($r) => ! empty($r['actualizado_shf'])); @endphp
            @if($actShf->isNotEmpty())* Venta cerrada propia llevada a hoy con el Índice SHF de Precios de la Vivienda ({{ $actShf->map(fn ($r) => ($r['actualizado_shf'] >= 0 ? '+' : '') . number_format($r['actualizado_shf'], 1) . '%')->implode(', ') }}).@endif
            Factores medidos en {{ number_format($cal['n'] ?? 0) }} anuncios de la zona: antigüedad {{ ! empty($cal['curva_medida']) ? 'con la curva de precios por edad de la zona' : 'con el método Ross-Heidecke (vida útil 70 años, sobre la construcción)' }};
            superficie con exponente {{ $cal['b'] ?? '—' }}; ubicación con la diferencia de precio de cada colonia contra su zona; negociación {{ (int) (\App\Services\Market\PrecioMercado::NEGOCIACION * 100) }}%.
        </p>
        @endif

        <div class="lbl" style="margin:5mm 0 2mm">Alcance de este documento</div>
        <p style="font-size:8.5px;color:#334155;margin:2px 0 0;line-height:1.6;">
            Esta es una <strong>opinión de valor</strong> elaborada por {{ $siteName }} con metodología de homologación de comparables y datos del Observatorio de Precios
            (monitoreo continuo de la oferta publicada en Benito Juárez, verificada inmueble por inmueble, sin repetidos ni valores atípicos). Refleja el valor de mercado estimado a la fecha
            y está vigente 90 días. <strong>No sustituye un avalúo</strong> firmado por perito valuador con cédula, necesario para crédito hipotecario,
            trámites fiscales o notariales. La superficie se toma de la información proporcionada; las áreas abiertas privadas se ponderan al 50%.
            Metodología del Observatorio: homedelvalle.mx/precios/metodologia.
        </p>
        <div class="nota-legal">
            Esta Opinión de Valor la elabora {{ $siteName }} con base en datos de oferta publicada y los ajustes estadísticos descritos en este documento.
            <b>No constituye un avalúo</b> con efectos fiscales, notariales o de crédito hipotecario; para esos efectos se requiere un perito valuador con cédula.
            El valor de cierre depende de las condiciones de cada negociación. Las estimaciones de impuestos son de orientación; confirma el cálculo del ISR con tu notario.
            @if($conSeduvi) Uso de suelo: zonificación oficial publicada por SEDUVI (hoy Secretaría de Planeación, Ordenamiento Territorial y Coordinación Metropolitana); registro catastral: Catastro de la Ciudad de México (padrón 2021), publicados en el Sistema de Información Geográfica de la CDMX. Información pública e indicativa; para efectos legales consulta el Certificado Único de Zonificación de Uso del Suelo. @endif
            © {{ now()->year }} {{ $siteName }}.
        </div>
</div>
