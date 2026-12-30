@extends('layouts.app-sidebar')
@section('title', 'Opinión de Valor')

@section('styles')
/* ── Waterfall ── */
.wf-table { width:100%; border-collapse:collapse; }
.wf-table td { padding:.55rem .75rem; vertical-align:middle; font-size:.83rem; }
.wf-table tr:not(:last-child) td { border-bottom:1px solid #f0f2f5; }
.wf-bar-wrap { width:140px; }
.wf-bar {
    height:7px; border-radius:4px; min-width:2px;
    transition:width .3s;
}
.wf-bar.positive { background:#10b981; }
.wf-bar.negative { background:#ef4444; }
.wf-bar.neutral  { background:#e5e7eb; width:100%!important; }
.wf-pct { font-size:.75rem; font-weight:600; min-width:52px; text-align:right; }
.wf-pct.positive { color:#16a34a; }
.wf-pct.negative { color:#dc2626; }
.wf-pct.neutral  { color:#9ca3af; }
.wf-price { font-size:.82rem; color:#374151; font-weight:500; min-width:90px; text-align:right; }

/* ── Resumen ── */
.summary-card {
    border-radius:10px; padding:1.5rem;
    background:linear-gradient(135deg,#1e3a5f,#2563eb);
    color:#fff; margin-bottom:1.5rem;
}
.summary-card .price-main {
    font-size:2rem; font-weight:700; letter-spacing:-1px; line-height:1;
}
.summary-card .price-sub { font-size:.85rem; opacity:.75; margin-top:.3rem; }
.summary-card .range-bar {
    display:flex; align-items:center; gap:.5rem;
    margin-top:1rem; font-size:.8rem; opacity:.85;
}
.range-track {
    flex:1; height:4px; background:rgba(255,255,255,.2); border-radius:2px; position:relative;
}
.range-fill { position:absolute; top:0; height:4px; background:rgba(255,255,255,.7); border-radius:2px; }
@endsection

@section('content')
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">Opinión de Valor</div>
            <div class="ui-franja-sub">@if($valuation->property)
                {{ Str::limit($valuation->property->title, 60) }}
                &nbsp;·&nbsp;
            @endif
            {{ $valuation->colonia?->name ?? $valuation->input_colonia_raw ?? 'Sin colonia' }}
            &nbsp;·&nbsp; {{ $valuation->created_at->format('d/m/Y') }}</div>
        </div>
        <div class="ui-acciones-franja"><div style="display:flex;gap:.5rem;">
        <a href="{{ route('admin.valuations.edit', $valuation) }}" class="btn btn-outline">Editar datos</a>
        <a href="{{ route('admin.valuations.index') }}" class="btn btn-outline">← Volver</a>
    </div></div>
    </div>
</div>

@if($valuation->diagnosis === 'insufficient_data')
<div class="alert alert-error" style="margin-bottom:1.5rem;">
    <strong>Sin datos de mercado para esta colonia.</strong>
    No hay precios registrados para calcular la valuación.
    Agrega precios al módulo de mercado o selecciona otra colonia.
</div>
@endif

<div style="display:grid;grid-template-columns:1fr 280px;gap:1.5rem;align-items:start;">

    {{-- ══ COLUMNA PRINCIPAL ══ --}}
    <div>

        {{-- Resumen ejecutivo --}}
        @if($valuation->suggested_list_price)
        <div class="summary-card">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;">
                <div>
                    <div style="font-size:.72rem;text-transform:uppercase;letter-spacing:1px;opacity:.65;margin-bottom:.4rem;">
                        Precio sugerido de salida
                    </div>
                    <div class="price-main">${{ number_format($valuation->suggested_list_price) }} <span style="font-size:.55em;font-weight:600;opacity:.6;">MXN</span></div>
                    <div class="price-sub">
                        ${{ number_format($valuation->adjusted_price_m2) }}/m² MXN
                        · {{ number_format($valuation->input_m2_const ?? $valuation->input_m2_total) }}m²
                    </div>
                </div>
                <div style="text-align:right;">
                    <div style="font-size:.7rem;opacity:.65;text-transform:uppercase;letter-spacing:.5px;margin-bottom:.4rem;">
                        Diagnóstico
                    </div>
                    @php
                        $diagIcon = match($valuation->diagnosis) {
                            'on_market'    => '●',
                            'above_market' => '▲',
                            'opportunity'  => '▼',
                            default        => '?',
                        };
                    @endphp
                    <div style="font-size:.95rem;font-weight:600;">
                        {{ $diagIcon }} {{ $valuation->diagnosis_label }}
                    </div>
                    <div style="font-size:.75rem;opacity:.65;margin-top:.25rem;">
                        Confianza: {{ ['high'=>'Alta','medium'=>'Media','low'=>'Baja'][$valuation->confidence] ?? '—' }}
                    </div>
                </div>
            </div>

            {{-- Barra de rango --}}
            <div class="range-bar">
                <span>${{ number_format($valuation->total_value_low) }}</span>
                <div class="range-track">
                    <div class="range-fill" style="left:0;right:0;"></div>
                </div>
                <span>${{ number_format($valuation->total_value_high) }}</span>
            </div>
            <div style="font-size:.72rem;opacity:.55;margin-top:.3rem;text-align:center;">
                Rango estimado del inmueble
            </div>
        </div>
        @endif

        {{-- De dónde sale la base (2026-11-29, docs/funcionalidades/observatorio-y-valuacion.md) --}}
        @php
            $bm = $valuation->base_meta ?? [];
            $compsBase = ! empty($bm['ids']) ? \App\Models\MarketComparable::with('colonia')->whereIn('id', $bm['ids'])->orderBy('price_m2')->get() : collect();
        @endphp
        @if($bm)
        <div class="card" style="margin-bottom:1rem;">
            <div class="card-header"><h3 class="card-title">Cómo se calculó la base</h3></div>
            <div class="card-body" style="font-size:.85rem;line-height:1.6;">
                @if(isset($bm['tope']))
                <div style="background:#fef3c7;color:#92400e;padding:.5rem .7rem;border-radius:6px;margin-bottom:.6rem;">Los ajustes sumaban {{ $bm['tope'] > 0 ? '+' : '' }}{{ $bm['tope'] }}% contra la base y se limitaron a ±{{ (int) (\App\Services\Valuation\ValuationEngine::TOPE_AJUSTES * 100) }}%. Revisa la captura y la base.</div>
                @endif
                @if(! empty($bm['alerta']))
                <div style="background:#fee2e2;color:#991b1b;padding:.5rem .7rem;border-radius:6px;margin-bottom:.6rem;">⚠ {{ $bm['alerta'] }} No se puede finalizar ni entregar así.</div>
                @endif
                @if(($bm['metodo'] ?? '') === 'comparables' && ! empty($bm['homologacion']))
                    {{-- Homologación por comparable, método SHF (2026-12-02) --}}
                    <strong>{{ $bm['n'] }} comparables homologados</strong>
                    de {{ str_starts_with($bm['ambito'] ?? '', 'colonia') ? 'su colonia' : 'su zona' }}{{ str_contains($bm['ambito'] ?? '', 'todas') ? ' (todas las antigüedades)' : ', de su misma antigüedad' }}@if(! empty($bm['propios'])), {{ $bm['propios'] }} ventas cerradas propias @endif.
                    Cada uno se lleva a tu inmueble con sus factores (negociación, ubicación, superficie, edad, cajones y baños) y se promedian ponderando a los más parecidos:
                    <strong>${{ number_format($bm['base']) }}/m²</strong>.
                    @include('admin.valuations._grupo_comparables')
                    <table style="width:100%;font-size:.78rem;margin:.5rem 0;border-collapse:collapse;">
                        <tr style="color:var(--text-muted);text-align:left;"><th></th><th style="text-align:right;">Mínimo</th><th style="text-align:right;">Promedio</th><th style="text-align:right;">Máximo</th></tr>
                        <tr style="border-top:1px solid var(--border);"><td>Directos (oferta)</td><td style="text-align:right;">${{ number_format($bm['directos']['min'] ?? 0) }}</td><td style="text-align:right;">${{ number_format($bm['directos']['promedio'] ?? 0) }}</td><td style="text-align:right;">${{ number_format($bm['directos']['max'] ?? 0) }}</td></tr>
                        <tr style="border-top:1px solid var(--border);"><td><strong>Homologados</strong></td><td style="text-align:right;">${{ number_format($bm['homologados']['min'] ?? 0) }}</td><td style="text-align:right;"><strong>${{ number_format($bm['homologados']['promedio'] ?? 0) }}</strong></td><td style="text-align:right;">${{ number_format($bm['homologados']['max'] ?? 0) }}</td></tr>
                    </table>
                    <div style="color:var(--text-muted);font-size:.8rem;">
                        Dispersión de los homologados: {{ isset($bm['cv']) ? round($bm['cv'] * 100) . '%' : '—' }}{{ ($bm['cv'] ?? 0) > 0.2 ? ' (alta: revisa los comparables)' : '' }}.
                        @if(! empty($bm['fuera'])) {{ $bm['fuera'] }} comparable(s) descartados por ser demasiado distintos (factor resultante fuera de 0.80–1.20). @endif
                        Factores medidos en {{ number_format($bm['calibracion']['n'] ?? 0) }} anuncios de su zona:
                        curva de antigüedad {{ ! empty($bm['calibracion']['curva_medida']) ? 'medida' : 'Ross-Heidecke (vida útil 70 años)' }},
                        superficie con exponente {{ $bm['calibracion']['b'] ?? '—' }}{{ empty($bm['calibracion']['b_medido']) ? ' (valor por defecto)' : '' }}.
                        A los anuncios se les quita {{ (int) (\App\Services\Market\PrecioMercado::NEGOCIACION * 100) }}% de negociación.
                        @if((float) $valuation->input_m2_exterior > 0) Superficie ponderada: {{ number_format((float) ($valuation->input_m2_const ?: $valuation->input_m2_total)) }} m² interiores + 50% de {{ number_format((float) $valuation->input_m2_exterior) }} m² exteriores = {{ number_format(\App\Services\Valuation\ValuationEngine::superficiePonderada($valuation), 1) }} m². @endif
                    </div>
                @elseif(($bm['metodo'] ?? '') === 'comparables')
                    <strong>{{ $bm['n'] }} comparables reales</strong>: mediana ${{ number_format($bm['base']) }}/m² (valuación anterior a la homologación; pulsa Recalcular).
                @elseif(($bm['metodo'] ?? '') === 'terreno')
                    <strong>Valor por terreno</strong>: lo que una constructora puede pagar por m² de terreno con su uso de suelo (ver abajo).
                @elseif(($bm['metodo'] ?? '') === 'manual')
                    Precio base fijado a mano para esta valuación.
                @else
                    <strong>Promedio de la zona</strong> para su antigüedad
                    @if(! empty($bm['zona_n'])) ({{ $bm['zona_n'] }} anuncios)@endif — hay {{ $bm['n'] ?? 0 }} comparables cercanos, se necesitan 6 para usarlos.
                    @if(! empty($bm['ajuste_tipo']['factor'])) El dato de zona es de casas solas: se llevó a condominio con el factor medido ×{{ number_format($bm['ajuste_tipo']['factor'], 3) }}. @endif
                @endif
                @if(! empty($bm['terreno']))
                @php $tr = $bm['terreno']; @endphp
                <div style="margin-top:.6rem;padding:.6rem .75rem;border:1px solid var(--border);border-radius:8px;background:#f8fafc;">
                    <strong>Valor por terreno</strong> (casa de {{ \App\Services\Valuation\ValuationEngine::ANIOS_PISO_TERRENO }}+ años o terreno):
                    con {{ number_format($tr['terreno_m2']) }} m² de terreno y {{ $tr['niveles'] }} niveles, una constructora haría
                    ~{{ $tr['viviendas'] }} viviendas ({{ number_format($tr['m2_vendibles']) }} m² vendibles a ${{ number_format($tr['precio_venta_nuevo_m2']) }}/m² de obra nueva)
                    y podría ofrecer por el predio <strong>${{ number_format($tr['oferta']) }}</strong>
                    @if($tr['condominio'] && $tr['parte']) (la parte de su indiviso, {{ round($tr['parte'] * 100) }}%)@endif
                    — ${{ number_format($tr['oferta_m2_terreno']) }} por m² de terreno.
                    <div style="margin-top:.25rem;color:var(--text-muted);font-size:.8rem;">
                        @if(($bm['manda'] ?? null) === 'terreno')
                            <strong style="color:#166534;">Manda el terreno:</strong> vale más que por comparables, así que el valor medio se subió a este piso.
                        @elseif($tr['condominio'])
                            Solo como referencia: en condominio se necesita que todos los dueños vendan para que una constructora compre el predio.
                        @elseif($tr['aplica_piso'])
                            Los comparables dan más que el terreno, así que manda el valor por comparables.
                        @endif
                    </div>
                </div>
                @endif
                @if(isset($bm['dias_datos']))
                <div style="margin-top:.35rem;color:{{ $bm['dias_datos'] > 45 ? '#b45309' : 'var(--text-muted)' }};">
                    Datos de mercado de hace {{ $bm['dias_datos'] }} días{{ $bm['dias_datos'] > 45 ? ' — están viejos: revisa el Observatorio de precios.' : '.' }}
                </div>
                @endif
                @if(! empty($bm['homologacion']))
                <details style="margin-top:.5rem;">
                    <summary style="cursor:pointer;font-weight:600;color:var(--primary);">Ver la tabla de homologación ({{ count($bm['homologacion']) }} comparables)</summary>
                    <div style="overflow-x:auto;">
                    <table style="width:100%;font-size:.74rem;margin-top:.4rem;border-collapse:collapse;white-space:nowrap;">
                        <tr style="color:var(--text-muted);text-align:left;"><th>Comparable</th><th>m²</th><th>Años</th><th>Rec/Baños/Caj</th><th style="text-align:right;">$/m² oferta</th><th>Neg.</th><th>Ubic.</th><th>Sup.</th><th>Edad</th><th>Caj.</th><th>Baños</th><th>F. result.</th><th style="text-align:right;">$/m² homologado</th></tr>
                        @foreach($bm['homologacion'] as $c)
                        <tr style="border-top:1px solid var(--border);{{ $c['dentro'] ? '' : 'opacity:.45;text-decoration:line-through;' }}">
                            <td>@if($c['propio'])<strong>Venta propia</strong>@if(! empty($c['actualizado_shf'])) <span title="Precio llevado a hoy con el Índice SHF">· SHF {{ $c['actualizado_shf'] >= 0 ? '+' : '' }}{{ number_format($c['actualizado_shf'], 1) }}%</span>@endif @elseif($c['url'])<a href="{{ $c['url'] }}" target="_blank" rel="noopener">{{ $c['colonia'] ?: ($c['portal'] ?: 'anuncio') }} ↗</a>@else{{ $c['colonia'] ?: 'anuncio' }}@endif</td>
                            <td>{{ number_format($c['m2']) }}</td><td>{{ $c['edad'] ?? '—' }}</td>
                            <td>{{ $c['recamaras'] ?? '—' }}/{{ $c['banos'] ?? '—' }}/{{ $c['estac'] ?? '—' }}</td>
                            <td style="text-align:right;">${{ number_format($c['pm2']) }}</td>
                            @foreach(['negociacion','ubicacion','superficie','edad','cajones','banos'] as $fk)<td>{{ number_format($c['factores'][$fk] ?? 1, 2) }}</td>@endforeach
                            <td><strong>{{ number_format($c['fre'], 2) }}</strong></td>
                            <td style="text-align:right;"><strong>${{ number_format($c['pm2_homologado']) }}</strong></td>
                        </tr>
                        @endforeach
                    </table>
                    </div>
                    <div style="font-size:.74rem;color:var(--text-muted);margin-top:.3rem;">Tachados: fuera de rango (factor resultante menor a 0.80 o mayor a 1.20), no se usan.</div>
                </details>
                @elseif($compsBase->isNotEmpty())
                <details style="margin-top:.5rem;">
                    <summary style="cursor:pointer;font-weight:600;color:var(--primary);">Ver los {{ $compsBase->count() }} comparables</summary>
                    <table style="width:100%;font-size:.78rem;margin-top:.4rem;border-collapse:collapse;">
                        @foreach($compsBase as $c)
                        <tr style="border-top:1px solid var(--border);"><td>{{ $c->colonia?->name ?? ($c->colonia_raw ?: '—') }}</td><td>{{ number_format((float) $c->m2_construction) }} m²</td><td style="text-align:right;">${{ number_format((float) $c->price_m2) }}/m²</td></tr>
                        @endforeach
                    </table>
                </details>
                @endif
            </div>
        </div>
        @endif

        {{-- Waterfall de ajustes --}}
        @if($valuation->adjustments->isNotEmpty())
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Factores de ajuste</h3>
                @php $activeSnap = $valuation->activeSnapshot(); @endphp
                @if($activeSnap)
                <span style="font-size:.73rem;color:#6b7280;">
                    Fuente: {{ $valuation->snapshot_source === 'zone' ? 'Zona' : 'Colonia' }}
                    · {{ $activeSnap->period->format('M Y') }}
                    · <span style="font-size:.65rem;padding:.15rem .45rem;border-radius:4px;font-weight:600;background:{{ match($activeSnap->confidence) {'high'=>'#f0fdf4','medium'=>'#fffbeb',default=>'#f8fafc'} }};color:{{ match($activeSnap->confidence) {'high'=>'#16a34a','medium'=>'#d97706',default=>'#94a3b8'} }};">
                        {{ ['high'=>'Alta','medium'=>'Media','low'=>'Baja'][$activeSnap->confidence] ?? '?' }}
                    </span>
                    @if($valuation->snapshot_source === 'zone')
                    <span style="font-size:.63rem;color:#2563eb;">● Zona</span>
                    @endif
                </span>
                @endif
            </div>
            <div class="card-body" style="padding:0;">
                <table class="wf-table">
                    {{-- Fila base --}}
                    <tr style="background:#f8fafc;">
                        <td style="font-weight:600;color:#374151;">
                            Precio base zona
                            @if($valuation->input_base_price_override)
                            <div style="font-size:.72rem;color:#b45309;font-weight:400;">
                                ✎ Fijado manualmente
                            </div>
                            @elseif($valuation->colonia)
                            <div style="font-size:.72rem;color:#6b7280;font-weight:400;">
                                {{ $valuation->colonia->name }}
                                @if($valuation->snapshot_source === 'zone')
                                    · Datos de zona
                                @endif
                            </div>
                            @endif
                        </td>
                        <td class="wf-bar-wrap"></td>
                        <td class="wf-pct neutral">—</td>
                        <td class="wf-price">${{ number_format($valuation->base_price_m2) }}/m²</td>
                    </tr>

                    {{-- Factores --}}
                    @php $maxAbs = $valuation->adjustments->max(fn($a) => abs($a->adjustment_value)) ?: 1; @endphp
                    @foreach($valuation->adjustments as $adj)
                    @php
                        $isPos     = $adj->is_positive;
                        $isNeutral = $adj->is_neutral;
                        $barWidth  = $isNeutral ? 100 : min(100, round(abs($adj->adjustment_value) / $maxAbs * 100));
                        $barClass  = $isNeutral ? 'neutral' : ($isPos ? 'positive' : 'negative');
                    @endphp
                    <tr>
                        <td>
                            <div style="font-weight:500;">{{ $adj->factor_label }}</div>
                            @if($adj->explanation)
                            <div style="font-size:.72rem;color:#9ca3af;margin-top:1px;">{{ $adj->explanation }}</div>
                            @endif
                        </td>
                        <td class="wf-bar-wrap">
                            <div class="wf-bar {{ $barClass }}" style="width:{{ $barWidth }}%;"></div>
                        </td>
                        <td class="wf-pct {{ $barClass }}">{{ $adj->formatted_value }}</td>
                        <td class="wf-price">${{ number_format($adj->price_after) }}/m²</td>
                    </tr>
                    @endforeach

                    {{-- Total --}}
                    <tr style="background:#f8fafc;border-top:2px solid #e5e7eb;">
                        <td style="font-weight:700;color:#111827;">Precio m² ajustado</td>
                        <td></td>
                        @php $totalPct = round((($valuation->adjusted_price_m2 - $valuation->base_price_m2) / $valuation->base_price_m2) * 100, 1); @endphp
                        <td class="wf-pct {{ $totalPct >= 0 ? 'positive' : 'negative' }}">
                            {{ ($totalPct >= 0 ? '+' : '') . $totalPct }}%
                        </td>
                        <td class="wf-price" style="font-weight:700;font-size:.9rem;">
                            ${{ number_format($valuation->adjusted_price_m2) }}/m²
                        </td>
                    </tr>
                </table>
            </div>
        </div>
        @endif

        {{-- Análisis profesional IA --}}
        @if($valuation->narrative_status === 'pending')
        <div class="card" style="border-left:3px solid #2563eb;">
            <div class="card-body" style="padding:.9rem 1.1rem;">
                <p style="font-size:.83rem;color:#1e3a8a;margin:0;">✨ Generando análisis profesional de IA… aparece aquí en uno o dos minutos, sin que tengas que hacer nada más (recarga la página para verlo).</p>
            </div>
        </div>
        @elseif($valuation->narrative_status === 'failed')
        <div class="card" style="border-left:3px solid #f59e0b;">
            <div class="card-body" style="padding:.9rem 1.1rem;">
                <p style="font-size:.83rem;color:#92400e;margin:0;">⚠️ No se pudo generar el análisis profesional de IA. Los precios y ajustes de arriba son correctos — dale clic a <strong>🔄 Recalcular</strong> para intentar generarlo de nuevo.</p>
                @if($valuation->narrative_error)
                <details style="margin-top:.5rem;">
                    <summary style="font-size:.72rem;color:#92400e;cursor:pointer;">Detalle técnico (solo staff)</summary>
                    <pre style="font-size:.7rem;color:#78350f;white-space:pre-wrap;background:#fffbeb;padding:.5rem;border-radius:4px;margin-top:.3rem;max-height:400px;overflow-y:auto;">{{ $valuation->narrative_error }}</pre>
                </details>
                @endif
            </div>
        </div>
        @endif
        @if($valuation->ai_narrative)
        @php $n = $valuation->ai_narrative; @endphp
        <div class="card" style="border-left:3px solid #2563eb;">
            <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
                <h3 class="card-title">Análisis profesional IA</h3>
                <span style="font-size:.68rem;background:#eff6ff;color:#2563eb;padding:.2rem .6rem;border-radius:20px;font-weight:600;">Claude</span>
            </div>
            <div class="card-body" style="display:flex;flex-direction:column;gap:1.25rem;">

                @if(!empty($n['market_context']))
                <div>
                    <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#9ca3af;margin-bottom:.35rem;">
                        Mercado · {{ $valuation->colonia?->name ?? 'Zona' }}
                    </div>
                    <p style="font-size:.875rem;color:#374151;line-height:1.65;margin:0;">{{ $n['market_context'] }}</p>
                </div>
                @endif

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
                    @if(!empty($n['property_strengths']))
                    <div style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:7px;padding:.85rem 1rem;">
                        <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#15803d;margin-bottom:.35rem;">Fortalezas</div>
                        <p style="font-size:.83rem;color:#14532d;line-height:1.6;margin:0;">{{ $n['property_strengths'] }}</p>
                    </div>
                    @endif
                    @if(!empty($n['property_risks']))
                    <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:7px;padding:.85rem 1rem;">
                        <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#dc2626;margin-bottom:.35rem;">Riesgo principal</div>
                        <p style="font-size:.83rem;color:#7f1d1d;line-height:1.6;margin:0;">{{ $n['property_risks'] }}</p>
                    </div>
                    @endif
                </div>

                @if(!empty($n['recommendation']))
                <div style="background:#f0f7ff;border:1px solid #bfdbfe;border-radius:7px;padding:.85rem 1rem;">
                    <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#2563eb;margin-bottom:.35rem;">Recomendación comercial</div>
                    <p style="font-size:.875rem;color:#1e3a8a;line-height:1.65;margin:0;">{{ $n['recommendation'] }}</p>
                </div>
                @endif

                @if(!empty($n['key_factors']) && is_array($n['key_factors']))
                <div>
                    <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:#9ca3af;margin-bottom:.5rem;">Factores clave</div>
                    <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
                        @foreach($n['key_factors'] as $f)
                        <span style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:20px;padding:.25rem .75rem;font-size:.78rem;color:#1e3a8a;font-weight:500;">{{ $f }}</span>
                        @endforeach
                    </div>
                </div>
                @endif

            </div>
        </div>
        @endif

        {{-- Características del inmueble --}}
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Características capturadas</h3>
                <a href="{{ route('admin.valuations.edit', $valuation) }}" style="font-size:.78rem;color:#2563eb;">Editar</a>
            </div>
            <div class="card-body" style="padding:0;">
                @php
                $chars = [
                    'Colonia'        => $valuation->colonia?->name ?? $valuation->input_colonia_raw ?? '—',
                    'Tipo'           => $valuation->type_label,
                    'm² totales'     => number_format($valuation->input_m2_total) . ' m²',
                    'm² construcción'=> $valuation->input_m2_const ? number_format($valuation->input_m2_const) . ' m²' : '—',
                    'm² exteriores privados' => (float) $valuation->input_m2_exterior > 0 ? number_format((float) $valuation->input_m2_exterior) . ' m² (al 50%)' : '—',
                    'Agua'           => ['cisterna' => 'Cisterna', 'tinaco' => 'Tinaco suficiente', 'insuficiente' => 'Reserva insuficiente'][$valuation->input_water_supply] ?? '—',
                    'Antigüedad'     => $valuation->input_age_years . ' años',
                    'Conservación'   => $valuation->condition_label,
                ] + ($valuation->input_type === 'apartment' && $valuation->input_building_condition ? [
                    'Cond. edificio' => $valuation->building_condition_label ?? '—',
                ] : []) + [
                    'Recámaras'      => $valuation->input_bedrooms,
                    'Baños'          => $valuation->bathrooms_display,
                    'Estacionamiento'=> $valuation->input_parking > 0
                        ? $valuation->input_parking . ' cajón(es) — ' . $valuation->parking_type_label
                        : 'Sin estacionamiento',
                    'Piso'           => $valuation->input_floor ?? '—',
                    'Elevador'       => $valuation->input_has_elevator ? 'Sí' : 'No',
                    'Rooftop'        => $valuation->input_has_rooftop ? 'Sí' : '—',
                    'Balcón'         => $valuation->input_has_balcony ? 'Sí' : '—',
                    'Cuarto servicio'=> $valuation->input_has_service_room ? 'Sí' : '—',
                    'Bodega'         => $valuation->input_has_storage ? 'Sí' : '—',
                ] + (($valuation->input_has_gym || $valuation->input_has_pool || $valuation->input_has_lobby) ? [
                    'Gimnasio'       => $valuation->input_has_gym   ? 'Sí' : '—',
                    'Alberca'        => $valuation->input_has_pool  ? 'Sí' : '—',
                    'Lobby'          => $valuation->input_has_lobby ? 'Sí' : '—',
                ] : []) + (($valuation->input_has_doorman || $valuation->input_has_security_cameras || $valuation->input_has_intercom || $valuation->input_has_alarm) ? [
                    'Portero/Guardia'=> $valuation->input_has_doorman ? 'Sí' : '—',
                    'Cámaras'        => $valuation->input_has_security_cameras ? 'Sí' : '—',
                    'Intercomunicador'=> $valuation->input_has_intercom ? 'Sí' : '—',
                    'Alarma'         => $valuation->input_has_alarm ? 'Sí' : '—',
                ] : []) + (($valuation->input_has_natural_gas || $valuation->input_has_cistern) ? [
                    'Gas natural'    => $valuation->input_has_natural_gas ? 'Sí' : '—',
                    'Cisterna'       => $valuation->input_has_cistern ? 'Sí' : '—',
                ] : []) + ($valuation->input_street_type ? [
                    'Entorno'        => $valuation->street_type_label,
                ] : []) + ($valuation->input_views ? [
                    'Vistas'         => $valuation->views_label,
                ] : []) + ($valuation->input_legal_status ? [
                    'Estado legal'   => $valuation->legal_status_label,
                ] : []) + ($valuation->input_maintenance_fee ? [
                    'Mantenimiento'  => '$' . number_format($valuation->input_maintenance_fee) . '/mes',
                ] : []) + ($valuation->input_renovation_year ? [
                    'Remodelación'   => (string) $valuation->input_renovation_year,
                ] : []) + ($valuation->input_type === 'apartment' ? [
                    'Posición'       => match($valuation->input_unit_position) { 'exterior'=>'Exterior','interior'=>'Interior', default=>'—' },
                    'Orientación'    => $valuation->input_orientation ? ucfirst($valuation->input_orientation) : '—',
                    'Historial sísmico' => match($valuation->input_seismic_status) {
                        'none'               => 'Sin daño conocido',
                        'damaged_repaired'   => 'Dañado — reparado',
                        'damaged_reinforced' => 'Dañado — reforzado',
                        'unknown'            => 'Desconocido',
                        default              => '—',
                    },
                ] : []);
                @endphp
                <div style="display:grid;grid-template-columns:repeat(3,1fr);">
                    @foreach($chars as $lbl => $val)
                    <div style="padding:.5rem 1.25rem;border-bottom:1px solid #f0f2f5;border-right:1px solid #f0f2f5;font-size:.82rem;">
                        <div style="color:#9ca3af;font-size:.7rem;text-transform:uppercase;letter-spacing:.3px;font-weight:600;">{{ $lbl }}</div>
                        <div style="color:#1f2937;font-weight:500;margin-top:2px;">{{ $val }}</div>
                    </div>
                    @endforeach
                </div>
                @if($valuation->input_notes)
                <div style="padding:.75rem 1.25rem;font-size:.83rem;color:#6b7280;border-top:1px solid #f0f2f5;">
                    <strong style="color:#374151;">Notas:</strong> {{ $valuation->input_notes }}
                </div>
                @endif
            </div>
        </div>

        {{-- Uso de suelo y catastro (SEDUVI + catastro 2021) --}}
        @include('admin.valuations._seduvi')

        {{-- ══ AJUSTE DE PRECIO Y AUTORIZACIÓN ══ --}}
        @if($valuation->diagnosis !== 'insufficient_data')
        <div class="card" style="border-color:{{ $valuation->price_override_authorized ? '#86efac' : '#e2e8f0' }};">
            <div class="card-header" style="{{ $valuation->price_override_authorized ? 'background:#f0fdf4;' : '' }}">
                <h3 class="card-title" style="display:flex;align-items:center;gap:.5rem;">
                    @if($valuation->price_override_authorized)
                        <span style="color:#15803d;">&#10003;</span>
                    @else
                        <span>&#9998;</span>
                    @endif
                    Ajuste de precio y autorización
                </h3>
                @if($valuation->price_override_authorized)
                <span style="font-size:.73rem;background:#dcfce7;color:#15803d;padding:.15rem .55rem;border-radius:999px;font-weight:600;">
                    Autorizado para presentación
                </span>
                @endif
            </div>
            <div class="card-body">

                {{-- Precio base calculado --}}
                <div style="display:flex;justify-content:space-between;align-items:center;padding:.6rem .85rem;background:#f8fafc;border-radius:8px;margin-bottom:1rem;">
                    <span style="font-size:.82rem;color:var(--text-muted);">Precio calculado por el sistema</span>
                    <span style="font-size:1rem;font-weight:700;color:#374151;">${{ number_format($valuation->suggested_list_price) }}</span>
                </div>

                @if($valuation->price_override_authorized)
                {{-- Estado: autorizado --}}
                <div style="background:#f0fdf4;border:1.5px solid #86efac;border-radius:10px;padding:1rem;margin-bottom:1rem;">
                    <div style="font-size:.85rem;font-weight:700;color:#15803d;margin-bottom:.25rem;">
                        Precio de presentación autorizado
                    </div>
                    <div style="font-size:1.5rem;font-weight:800;color:#15803d;margin-bottom:.4rem;">
                        ${{ number_format((int)$valuation->price_override) }}
                    </div>
                    @if($valuation->price_override_notes)
                    <div style="font-size:.8rem;color:#374151;margin-bottom:.35rem;">
                        <strong>Justificación:</strong> {{ $valuation->price_override_notes }}
                    </div>
                    @endif
                    <div style="font-size:.75rem;color:#6b7280;">
                        Autorizado por {{ $valuation->priceOverrideUser?->name ?? 'Sistema' }}
                        · {{ $valuation->price_override_at?->format('d M Y H:i') }}
                    </div>
                </div>
                @endif

                {{-- Formulario de ajuste --}}
                <div id="priceAdjustForm">
                    <div style="margin-bottom:.85rem;">
                        <label style="display:block;font-size:.78rem;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.03em;margin-bottom:.35rem;">
                            Precio ajustado para presentación
                        </label>
                        <div style="position:relative;">
                            <span style="position:absolute;left:.75rem;top:50%;transform:translateY(-50%);color:var(--text-muted);font-weight:600;">$</span>
                            <input type="number" id="priceOverrideInput"
                                   class="form-input" style="padding-left:1.75rem;"
                                   value="{{ (int)($valuation->price_override ?? $valuation->suggested_list_price) }}"
                                   step="1000" min="100000" max="999999999"
                                   placeholder="{{ $valuation->suggested_list_price }}"
                                   oninput="updatePriceDiff(this.value)">
                        </div>
                        <div id="priceDiff" style="font-size:.75rem;margin-top:.3rem;color:var(--text-muted);"></div>
                    </div>
                    <div style="margin-bottom:1rem;">
                        <label style="display:block;font-size:.78rem;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:.03em;margin-bottom:.35rem;">
                            Justificación del ajuste
                        </label>
                        <textarea id="priceOverrideNotes" class="form-textarea" rows="2"
                                  placeholder="Ej: Se ajusta por remodelación reciente no capturada en datos de mercado, o por contexto de negociación del cliente…">{{ $valuation->price_override_notes }}</textarea>
                    </div>
                    <div style="display:flex;gap:.6rem;flex-wrap:wrap;">
                        <button type="button" class="btn btn-primary" onclick="authorizeOverride()" id="btnAuthorize" style="flex:1;">
                            &#10003; {{ $valuation->price_override_authorized ? 'Re-autorizar con nuevo precio' : 'Fijar y autorizar precio' }}
                        </button>
                        <button type="button" class="btn btn-outline btn-sm" onclick="saveOverride()" id="btnSaveOverride">
                            Guardar borrador
                        </button>
                        @if($valuation->price_override)
                        <button type="button" class="btn btn-danger btn-sm" onclick="clearOverride()">
                            &#215; Quitar
                        </button>
                        @endif
                    </div>
                    <div style="font-size:.76rem;color:#9ca3af;margin-top:.4rem;">
                        "Fijar y autorizar" establece el precio definitivo para presentar al cliente.
                        Se puede cambiar cuantas veces sea necesario antes de entregar.
                    </div>
                    <div id="overrideMsg" style="font-size:.82rem;margin-top:.6rem;display:none;"></div>
                </div>

            </div>
        </div>
        @endif

    </div>{{-- /columna principal --}}

    {{-- ══ SIDEBAR ══ --}}
    <div style="display:flex;flex-direction:column;gap:1.5rem;position:sticky;top:72px;">

        {{-- Cliente e inmueble + Enviar (2026-12-15, docs/funcionalidades/opinion-valor-entrega.md) --}}
        <div class="card" id="entrega" style="border:2px solid {{ $dueno ? '#bfdbfe' : '#fcd34d' }}">
            <div class="card-header"><h3 class="card-title">{{ $dueno ? '📤 Entregar al cliente' : '👤 ¿De quién es?' }}</h3></div>
            <div class="card-body" style="display:flex;flex-direction:column;gap:.6rem;font-size:.84rem">
            @if($dueno)
                <div>
                    <a href="{{ route('clients.show', $dueno) }}" style="font-weight:700;color:var(--text)">{{ $dueno->name }}</a>
                    <div style="color:var(--text-muted);font-size:.78rem">{{ \Illuminate\Support\Str::limit($valuation->property->address ?: $valuation->property->title, 48) }}</div>
                </div>
                @if($valuation->status === 'draft')
                    <div style="background:#fffbeb;color:#92400e;border-radius:8px;padding:.45rem .6rem;font-size:.76rem">Está en <b>borrador</b>. Al enviarla queda como <b>Entregada</b> y la ve en su Portal.</div>
                @elseif($valuation->delivered_at)
                    <div style="color:#047857;font-size:.78rem">✓ Entregada el {{ $valuation->delivered_at->translatedFormat('d M Y') }}</div>
                @endif
                @php $articuloEntrega = \App\Support\EntregaOpinionValor::articulo(); @endphp
                @if($articuloEntrega)
                    {{-- Va con la entrega (2026-12-16): sensibiliza el precio sin regañar; su apertura queda en la ficha --}}
                    <label style="display:flex;gap:.4rem;align-items:flex-start;font-size:.78rem;background:#f8fafc;border:1px solid #e8ecf2;border-radius:8px;padding:.45rem .55rem">
                        <input type="checkbox" id="entrega-articulo" checked style="margin-top:.15rem" onchange="document.querySelectorAll('.entrega-articulo').forEach(i=>i.value=this.checked?1:0)">
                        <span>📖 Incluir el artículo <a href="{{ \App\Services\InteresadosService::urlPublica('/blog/' . $articuloEntrega->slug) }}" target="_blank" rel="noopener">«{{ $articuloEntrega->title }}»</a><br><span style="color:var(--text-muted)">Te avisa en su ficha cuando lo abra.</span></span>
                    </label>
                @endif
                <form method="POST" action="{{ route('admin.valuations.correo', $valuation) }}" style="display:flex;flex-direction:column;gap:.35rem">
                    @csrf
                    @if($articuloEntrega)<input type="hidden" name="articulo" value="1" class="entrega-articulo">@endif
                    <input type="email" name="email" class="form-input" value="{{ $dueno->email }}" placeholder="correo del cliente" required style="font-size:.82rem">
                    <button class="btn btn-primary" style="width:100%">✉️ Enviar por correo (PDF adjunto)</button>
                </form>
                @if($dueno->whatsapp ?? $dueno->phone)
                <form method="POST" action="{{ route('admin.valuations.whatsapp', $valuation) }}" target="_blank">
                    @csrf
                    @if($articuloEntrega)<input type="hidden" name="articulo" value="1" class="entrega-articulo">@endif
                    <button class="btn btn-outline" style="width:100%;color:#15803d;border-color:#86efac">💬 Enviar por WhatsApp (con liga al PDF)</button>
                </form>
                @else
                    <div style="color:var(--text-muted);font-size:.76rem">Sin teléfono: agrégalo en su ficha para mandarla por WhatsApp.</div>
                @endif
            @else
                <p style="margin:0;color:var(--text-muted);font-size:.8rem">Esta opinión de valor no está ligada a ningún cliente: lígala para enviarla y que aparezca en su ficha y su Portal.</p>
                <form method="GET" action="{{ route('admin.valuations.show', $valuation) }}#entrega">
                    <label style="font-size:.75rem;font-weight:600">1. Cliente</label>
                    <select name="cliente" class="form-select" onchange="this.form.submit()" style="font-size:.82rem">
                        <option value="">— Elige (los más nuevos arriba) —</option>
                        @foreach($clientes as $c)<option value="{{ $c->id }}" @selected($elegido?->id === $c->id)>{{ $c->name }}{{ $c->phone ? ' · ' . $c->phone : '' }}</option>@endforeach
                    </select>
                </form>
                @if($elegido)
                <form method="POST" action="{{ route('admin.valuations.ligar', $valuation) }}" style="display:flex;flex-direction:column;gap:.35rem">
                    @csrf
                    <input type="hidden" name="client_id" value="{{ $elegido->id }}">
                    <label style="font-size:.75rem;font-weight:600">2. Inmueble</label>
                    @foreach($elegido->ownedProperties as $p)
                        <label style="display:flex;gap:.4rem;align-items:flex-start;font-size:.8rem"><input type="radio" name="property_id" value="{{ $p->id }}" @checked($loop->first) required> {{ \Illuminate\Support\Str::limit($p->address ?: $p->title, 46) }}</label>
                    @endforeach
                    <label style="display:flex;gap:.4rem;align-items:flex-start;font-size:.8rem"><input type="radio" name="property_id" value="nuevo" @checked($elegido->ownedProperties->isEmpty()) required> <span><b>Crear el inmueble</b> con los datos de esta valuación{{ $valuation->input_address ? ' (' . \Illuminate\Support\Str::limit($valuation->input_address, 30) . ')' : '' }}</span></label>
                    <button class="btn btn-primary" style="width:100%">Ligar a {{ \Illuminate\Support\Str::limit($elegido->name, 22) }}</button>
                </form>
                @endif
            @endif
            </div>
        </div>

        {{-- Acciones --}}
        <div class="card">
            <div class="card-header"><h3 class="card-title">Acciones</h3></div>
            <div class="card-body" style="display:flex;flex-direction:column;gap:.5rem;">

                <a href="{{ route('admin.valuations.edit', $valuation) }}" class="btn btn-primary" style="width:100%;text-align:center;">
                    🔄 Recalcular
                </a>

                <hr style="border:none;border-top:1px solid #e5e7eb;margin:.1rem 0;">

                {{-- Cambio de estado --}}
                <form method="POST" action="{{ route('admin.valuations.status', $valuation) }}">
                    @csrf @method('PATCH')
                    <div style="display:flex;gap:.4rem;">
                        @foreach(['draft'=>'Borrador','final'=>'Final','delivered'=>'Entregada'] as $s => $lbl)
                        <button type="submit" name="status" value="{{ $s }}"
                                class="btn btn-sm {{ $valuation->status === $s ? 'btn-primary' : 'btn-outline' }}"
                                style="flex:1;">
                            {{ $lbl }}
                        </button>
                        @endforeach
                    </div>
                </form>

                <hr style="border:none;border-top:1px solid #e5e7eb;margin:.1rem 0;">

                <a href="{{ route('admin.valuations.pdf', $valuation) }}"
                   target="_blank"
                   class="btn btn-outline" style="width:100%;text-align:center;">
                    📄 Generar PDF
                </a>

                @if($valuation->property)
                <a href="{{ route('properties.show', $valuation->property) }}" class="btn btn-outline" style="width:100%;text-align:center;">
                    🏠 Ver inmueble
                </a>
                @endif

                @if($captacion ?? null)
                <a href="{{ route('admin.captaciones.show', $captacion) }}" class="btn btn-outline" style="width:100%;text-align:center;">
                    📋 Ver captación
                </a>
                @endif

                <form method="POST" action="{{ route('admin.valuations.destroy', $valuation) }}"
                      onsubmit="return confirm('¿Eliminar esta valuación?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-outline" style="width:100%;color:#dc2626;border-color:#fecaca;">
                        Eliminar
                    </button>
                </form>
            </div>
        </div>

        {{-- Propietario / Cliente vinculado --}}
        @if($valuation->property?->owner)
        @php $owner = $valuation->property->owner; @endphp
        <div class="card">
            <div class="card-header"><h3 class="card-title">Propietario</h3></div>
            <div class="card-body" style="display:flex;flex-direction:column;gap:.4rem;">
                <div style="font-size:.88rem;font-weight:600;color:var(--text, #111827);">
                    {{ $owner->name }}
                </div>
                @if($owner->email)
                <div style="font-size:.78rem;color:var(--text-muted, #6b7280);">{{ $owner->email }}</div>
                @endif
                @if($owner->phone)
                <div style="font-size:.78rem;color:var(--text-muted, #6b7280);">{{ $owner->phone }}</div>
                @endif
                @if($owner->whatsapp)
                <a href="https://wa.me/{{ \App\Models\SiteSetting::waDigitos($owner->whatsapp) }}?text=Hola%20{{ urlencode($owner->name) }},%20te%20comparto%20la%20opini%C3%B3n%20de%20valor%20de%20tu%20inmueble."
                   target="_blank"
                   class="btn btn-outline" style="font-size:.75rem;padding:4px 10px;text-align:center;margin-top:.25rem;">
                    WhatsApp →
                </a>
                @endif
                <a href="{{ route('clients.show', $owner) }}" class="btn btn-outline"
                   style="font-size:.75rem;padding:4px 10px;text-align:center;">
                    Ver perfil del cliente →
                </a>
            </div>
        </div>
        @endif

        {{-- Registrar cierre real --}}
        @if(!$valuation->actual_sale_price && $valuation->suggested_list_price)
        <div class="card">
            <div class="card-header"><h3 class="card-title">Registrar precio de cierre</h3></div>
            <div class="card-body">
                <p style="font-size:.8rem;color:#6b7280;margin-bottom:.85rem;">
                    Cuando el inmueble se venda, registra el precio real para calibrar el modelo.
                </p>
                <form method="POST" action="{{ route('admin.valuations.record-sale', $valuation) }}"
                      style="display:flex;flex-direction:column;gap:.65rem;">
                    @csrf
                    <div>
                        <label style="display:block;font-size:.78rem;font-weight:600;color:#374151;margin-bottom:.25rem;">
                            Precio de cierre (MXN)
                        </label>
                        <input type="number" name="actual_sale_price" min="1" step="1000"
                               placeholder="{{ number_format($valuation->suggested_list_price, 0, '.', '') }}"
                               style="width:100%;padding:.45rem .7rem;border:1px solid #d1d5db;border-radius:6px;font-size:.85rem;box-sizing:border-box;"
                               required>
                    </div>
                    <div>
                        <label style="display:block;font-size:.78rem;font-weight:600;color:#374151;margin-bottom:.25rem;">
                            Fecha de cierre
                        </label>
                        <input type="date" name="closed_at" value="{{ now()->toDateString() }}"
                               style="width:100%;padding:.45rem .7rem;border:1px solid #d1d5db;border-radius:6px;font-size:.85rem;box-sizing:border-box;">
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%;">
                        Registrar cierre →
                    </button>
                </form>
            </div>
        </div>
        @elseif($valuation->actual_sale_price)
        <div class="card">
            <div class="card-header"><h3 class="card-title">Cierre registrado</h3></div>
            <div class="card-body" style="display:flex;flex-direction:column;gap:.5rem;">
                <div style="display:flex;justify-content:space-between;font-size:.85rem;">
                    <span style="color:#6b7280;">Precio de cierre</span>
                    <strong>${{ number_format($valuation->actual_sale_price) }}</strong>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:.85rem;">
                    <span style="color:#6b7280;">Precio sugerido</span>
                    <span>${{ number_format($valuation->suggested_list_price) }}</span>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:.85rem;">
                    <span style="color:#6b7280;">Precisión</span>
                    @php $acc = $valuation->accuracy_pct; @endphp
                    <strong style="color:{{ $acc >= -5 && $acc <= 5 ? '#15803d' : ($acc > 5 ? '#2563eb' : '#dc2626') }};">
                        {{ $acc >= 0 ? '+' : '' }}{{ $acc }}%
                    </strong>
                </div>
                @if($valuation->sale_recorded_at)
                <div style="font-size:.72rem;color:#9ca3af;margin-top:.25rem;">
                    Registrado {{ $valuation->sale_recorded_at->format('d M Y') }}
                </div>
                @endif
            </div>
        </div>
        @endif

        {{-- Detalles de cálculo --}}
        <div class="card">
            <div class="card-header"><h3 class="card-title">Detalles del cálculo</h3></div>
            <div class="card-body" style="padding:0;">
                @php
                $meta = [
                    'Precio base m²'     => '$' . number_format($valuation->base_price_m2),
                    'Precio ajustado m²' => '$' . number_format($valuation->adjusted_price_m2),
                    'Total bajo'         => '$' . number_format($valuation->total_value_low),
                    'Total medio'        => '$' . number_format($valuation->total_value_mid),
                    'Total alto'         => '$' . number_format($valuation->total_value_high),
                    'Fuente datos'       => $valuation->used_perplexity ? 'Perplexity + Interno' : 'Interno',
                    'Estado'             => $valuation->status_label,
                    'Creada por'         => $valuation->creator?->name ?? '—',
                    'Fecha'              => $valuation->created_at->format('d/m/Y H:i'),
                ];
                @endphp
                @foreach($meta as $lbl => $val)
                <div style="display:flex;justify-content:space-between;padding:.45rem 1rem;border-bottom:1px solid #f0f2f5;font-size:.78rem;">
                    <span style="color:#9ca3af;font-weight:600;text-transform:uppercase;font-size:.68rem;letter-spacing:.3px;">{{ $lbl }}</span>
                    <span style="color:#1f2937;font-weight:500;">{{ $val }}</span>
                </div>
                @endforeach
            </div>
        </div>

    </div>{{-- /sidebar --}}
</div>
@endsection

@section('scripts')
<script>
const VALUATION_ID = {{ $valuation->id }};
const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.content;
const SUGGESTED_PRICE = {{ $valuation->suggested_list_price ?? 0 }};

function updatePriceDiff(val) {
    const diff = parseInt(val) - SUGGESTED_PRICE;
    const el = document.getElementById('priceDiff');
    if (!el || !val || isNaN(diff)) { if(el) el.textContent = ''; return; }
    const pct = ((diff / SUGGESTED_PRICE) * 100).toFixed(1);
    el.textContent = (diff > 0 ? '↑ +' : '↓ ') + '$' + Math.abs(diff).toLocaleString() + ' (' + (diff > 0 ? '+' : '') + pct + '% respecto al precio calculado)';
    el.style.color = diff > 0 ? '#16a34a' : (diff < 0 ? '#dc2626' : '#9ca3af');
}

async function saveOverride() {
    await submitOverride('save');
}

async function authorizeOverride() {
    if (!confirm('¿Autorizar este precio para presentación al cliente?')) return;
    await submitOverride('authorize');
}

async function clearOverride() {
    if (!confirm('¿Quitar el ajuste manual y volver al precio calculado?')) return;
    await submitOverride('clear');
}

async function submitOverride(action) {
    const price = document.getElementById('priceOverrideInput')?.value;
    const notes = document.getElementById('priceOverrideNotes')?.value;
    const msgEl = document.getElementById('overrideMsg');
    const btnAuth = document.getElementById('btnAuthorize');
    const btnSave = document.getElementById('btnSaveOverride');

    if (btnAuth) btnAuth.disabled = true;
    if (btnSave) btnSave.disabled = true;
    if (msgEl) { msgEl.style.display = 'none'; }

    try {
        const res = await fetch(`/admin/valuations/${VALUATION_ID}/authorize`, {
            method: 'PATCH',
            headers: {
                'X-CSRF-TOKEN': CSRF_TOKEN,
                'Content-Type': 'application/json',
                'Accept': 'application/json',
            },
            body: JSON.stringify({ price_override: price, price_override_notes: notes, action }),
        });
        const data = await res.json();

        if (data.success) {
            msgEl.style.display = 'block';
            msgEl.style.color = '#15803d';
            msgEl.textContent = data.message;
            if (data.authorized) {
                setTimeout(() => window.location.reload(), 800);
            }
        } else {
            msgEl.style.display = 'block';
            msgEl.style.color = '#dc2626';
            msgEl.textContent = data.message ?? 'Error';
        }
    } catch(e) {
        if (msgEl) { msgEl.style.display = 'block'; msgEl.style.color = '#dc2626'; msgEl.textContent = 'Error de conexión'; }
    } finally {
        if (btnAuth) btnAuth.disabled = false;
        if (btnSave) btnSave.disabled = false;
    }
}

// Init diff display
document.addEventListener('DOMContentLoaded', () => {
    const input = document.getElementById('priceOverrideInput');
    if (input && input.value) updatePriceDiff(input.value);
});
</script>
@endsection
