@extends('layouts.app-sidebar')
@section('title', 'Índice SHF de Precios de la Vivienda')
{{-- Observatorio → 📈 Índice SHF (2026-12-30, docs/funcionalidades/indice-shf.md). Fuente oficial y pública: SÍ se nombra. --}}
@section('content')
@php
    $fmt = fn ($v) => $v === null ? '—' : (($v > 0 ? '+' : '') . number_format($v, 1) . ' %');
    $color = fn ($v) => $v === null ? 'var(--text-muted)' : ($v >= 0 ? '#047857' : '#b91c1c');
    $bj = collect($ambitos)->firstWhere('clave', \App\Support\IndiceShfDatos::BJ);
@endphp
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">📈 Índice SHF de Precios de la Vivienda</div>
            <div class="ui-franja-sub">Dato oficial de la Sociedad Hipotecaria Federal, calculado con <strong>avalúos de créditos</strong>: mide cuánto cambia el <strong>valor de cierre</strong> de la vivienda, no el precio de oferta. Sale cada trimestre y el CRM lo trae solo. No da precio por m² de una colonia: sirve para la plusvalía de la alcaldía y para actualizar precios viejos. Se puede citar: «fuente: SHF».</div>
        </div>
        <div class="ui-acciones-franja">
            <form method="POST" action="{{ route('admin.market.indice-shf.actualizar') }}">@csrf <button class="btn btn-outline">↻ Revisar si hay trimestre nuevo</button></form>
            <a href="{{ route('admin.market.cierre') }}" class="btn btn-outline">Cierre del mes →</a>
        </div>
    </div>
</div>

@if(! $hay)
    <x-ui.aviso>Aún no hay datos. Pulsa «Revisar si hay trimestre nuevo» o corre <code>php artisan market:indice-shf</code>.</x-ui.aviso>
@else
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem;margin-bottom:1rem;">
    <x-ui.kpi etiqueta="Benito Juárez · último año" :valor="$fmt($bj['anual'] ?? null)" color="verde" :sub="'al ' . \App\Support\IndiceShfDatos::periodoTexto($ultimo)" />
    <x-ui.kpi etiqueta="Benito Juárez · último trimestre" :valor="$fmt($bj['trimestral'] ?? null)" />
    <x-ui.kpi etiqueta="Benito Juárez · cinco años" :valor="$fmt($bj['cinco'] ?? null)" />
</div>

<div class="card" style="margin-bottom:1rem;">
    <div class="card-header"><strong>Cómo va el valor de la vivienda</strong> <span style="color:var(--text-muted);font-size:.8rem;">índice al cierre de cada trimestre</span></div>
    <div class="card-body"><x-ui.grafica id="shfSerie" :alto="240" /></div>
</div>

<div class="card" style="margin-bottom:1rem;">
    <div class="card-header"><strong>Por zona</strong></div>
    <div class="card-body" style="overflow-x:auto;">
        <table class="table" style="width:100%;font-size:.85rem;">
            <thead><tr><th>Zona</th><th style="text-align:right;">Índice</th><th style="text-align:right;">Trimestre</th><th style="text-align:right;">Un año</th><th style="text-align:right;">Cinco años</th><th>Dato</th></tr></thead>
            <tbody>
            @foreach($ambitos as $a)
                <tr @if($a['clave'] === \App\Support\IndiceShfDatos::BJ) style="font-weight:700;" @endif>
                    <td>{{ $a['nombre'] }}</td>
                    <td style="text-align:right;">{{ number_format($a['indice'], 2) }}</td>
                    <td style="text-align:right;color:{{ $color($a['trimestral']) }};">{{ $fmt($a['trimestral']) }}</td>
                    <td style="text-align:right;color:{{ $color($a['anual']) }};">{{ $fmt($a['anual']) }}</td>
                    <td style="text-align:right;color:{{ $color($a['cinco']) }};">{{ $fmt($a['cinco']) }}</td>
                    <td style="color:var(--text-muted);">{{ $a['periodo'] }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="card" style="margin-bottom:1rem;">
    <div class="card-header"><strong>Por tipo de vivienda</strong> <span style="color:var(--text-muted);font-size:.8rem;">la SHF solo lo publica para todo el país</span></div>
    <div class="card-body" style="overflow-x:auto;">
        <table class="table" style="width:100%;font-size:.85rem;">
            <thead><tr><th>Tipo</th><th style="text-align:right;">Trimestre</th><th style="text-align:right;">Un año</th><th style="text-align:right;">Cinco años</th></tr></thead>
            <tbody>
            @foreach($tipos as $a)
                <tr><td>{{ $a['nombre'] }}</td>
                    <td style="text-align:right;color:{{ $color($a['trimestral']) }};">{{ $fmt($a['trimestral']) }}</td>
                    <td style="text-align:right;color:{{ $color($a['anual']) }};">{{ $fmt($a['anual']) }}</td>
                    <td style="text-align:right;color:{{ $color($a['cinco']) }};">{{ $fmt($a['cinco']) }}</td></tr>
            @endforeach
            </tbody>
        </table>
        <p style="font-size:.78rem;color:var(--text-muted);margin:.5rem 0 0;">Fuente: Sociedad Hipotecaria Federal, Índice SHF de Precios de la Vivienda (datos abiertos, gob.mx). Mide el cambio de valor de viviendas con crédito hipotecario; no es precio por m² ni sustituye la Opinión de Valor.</p>
    </div>
</div>

@push('ui-scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const bj = @json($serieBj), cdmx = @json($serieCdmx), nal = @json($serieNal);
    new Chart(document.getElementById('shfSerie'), {
        type: 'line',
        data: { labels: Object.keys(bj), datasets: [
            { label: 'Benito Juárez', data: Object.values(bj), borderColor: '#2563eb', backgroundColor: '#2563eb', borderWidth: 2.5, pointRadius: 0, tension: .25 },
            { label: 'Ciudad de México', data: Object.keys(bj).map(k => cdmx[k] ?? null), borderColor: '#94a3b8', borderWidth: 1.5, pointRadius: 0, tension: .25 },
            { label: 'Nacional', data: Object.keys(bj).map(k => nal[k] ?? null), borderColor: '#cbd5e1', borderDash: [4, 4], borderWidth: 1.5, pointRadius: 0, tension: .25 },
        ]},
        options: { maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } },
            scales: { x: { ticks: { maxTicksLimit: 12 }, grid: { display: false } }, y: { grid: { color: '#f1f5f9' } } } }
    });
});
</script>
@endpush
@endif
@endsection
