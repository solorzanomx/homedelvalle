@extends('layouts.app-sidebar')
@section('title', 'Cierre del Observatorio')

@section('styles')
.cierre-tabla { width:100%; border-collapse:collapse; font-size:.82rem; }
.cierre-tabla th { text-align:left; font-size:.68rem; text-transform:uppercase; letter-spacing:.04em; color:var(--text-muted); padding:.45rem .6rem; border-bottom:1px solid var(--border); }
.cierre-tabla td { padding:.5rem .6rem; border-bottom:1px solid var(--border); vertical-align:middle; }
.cierre-sube { color:#15803d; font-weight:700; }
.cierre-baja { color:#b91c1c; font-weight:700; }
@endsection

@section('content')
{{-- Cierre mensual del Observatorio v3 (docs/funcionalidades/observatorio-y-valuacion.md) --}}
@php
    $tipos = ['apartment' => 'Departamento', 'house' => 'Casa', 'office' => 'Local/Oficina', 'land' => 'Terreno'];
    $edades = ['new' => 'Nuevo', 'mid' => 'Seminuevo', 'old' => 'Antiguo', 'all' => '—'];
    $ops = ['sale' => 'Venta', 'rent' => 'Renta'];
@endphp
<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:1rem;">
    <div>
        <h2 style="margin:0;font-size:1.15rem;">Cierre de {{ ucfirst($mes->translatedFormat('F Y')) }}</h2>
        <p style="margin:.25rem 0 0;font-size:.82rem;color:var(--text-muted);max-width:720px;">
            Anuncios reales de Propiedades.com y Casas y Terrenos, sin repetidos ni atípicos. Lo que cambió más de 8%, o es el primer dato real
            de una casilla que antes era estimada, espera tu aprobación: mientras, el sitio muestra el dato anterior.
        </p>
    </div>
    <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
        <a href="{{ route('admin.market.verificador') }}" class="btn btn-outline" title="Comparación mensual con un portal grande (lo lee Claude in Chrome)">🔎 Verificador externo</a>
        <a href="{{ route('admin.market.indice-shf') }}" class="btn btn-outline" title="Índice oficial de la SHF (avalúos, trimestral)">📈 Índice SHF</a>
        <a href="{{ route('admin.market.reporte') }}" class="btn btn-primary" title="PDF con los precios publicados, para prensa, LinkedIn, constructoras y propietarios">📄 Reporte trimestral (PDF)</a>
        <a href="{{ route('precios.metodologia') }}" target="_blank" class="btn btn-outline">Metodología pública</a>
        <a href="{{ route('admin.market.prices') }}" class="btn btn-outline">← Observatorio</a>
    </div>
</div>

<div class="card" style="margin-bottom:1rem;">
    <div class="card-body" style="display:flex;gap:1.5rem;flex-wrap:wrap;font-size:.85rem;">
        <div><strong>{{ $hechos }}</strong> de {{ $total }} trabajos del mes hechos</div>
        <div><strong>{{ $retenidos->count() }}</strong> por revisar</div>
        <div><strong>{{ $publicados->count() }}</strong> publicados</div>
        @if($fallidos)<div style="color:#b91c1c;"><strong>{{ $fallidos }}</strong> fallaron (se reintentan mañana)</div>@endif
        <div style="color:var(--text-muted);">Corre solo cada 10 minutos, un trabajo a la vez (zona × operación × tipo).</div>
    </div>
</div>

<div class="card" style="margin-bottom:1rem;">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
        <h3>Por revisar</h3>
        @if($retenidos->where('sample_size', '>=', \App\Models\MarketZoneSnapshot::MIN_PUBLICAR)->isNotEmpty())
        <form method="POST" action="{{ route('admin.market.cierre.publicar-todos') }}" onsubmit="return confirm('¿Publicar todos los que tienen 5 o más anuncios y un rango razonable?')">
            @csrf <button class="btn btn-sm btn-primary">Publicar todos los válidos</button>
        </form>
        @endif
    </div>
    <div class="card-body" style="padding:0;overflow-x:auto;">
        @if($retenidos->isEmpty())
        <p style="padding:1rem;color:var(--text-muted);font-size:.85rem;margin:0;">Nada por revisar.</p>
        @else
        <table class="cierre-tabla">
            <thead><tr><th>Zona</th><th>Casilla</th><th>Nuevo dato</th><th>Mitad central</th><th>Anuncios</th><th>Antes</th><th>Cambio</th><th>Por qué se retuvo</th><th title="Mediana de un portal grande que leemos una vez al mes (todas las antigüedades) contra la nuestra">Verificación</th><th></th></tr></thead>
            <tbody>
            @foreach($retenidos as $s)
            @php $cambio = $s->anterior_avg > 0 ? round(($s->price_m2_avg / $s->anterior_avg - 1) * 100) : null; @endphp
            <tr>
                <td>{{ $s->zone->name ?? '—' }}</td>
                <td>{{ $ops[$s->operation_type] }} · {{ $tipos[$s->property_type] ?? $s->property_type }} · {{ $edades[$s->age_category] ?? $s->age_category }}</td>
                <td><strong>${{ number_format($s->price_m2_avg) }}</strong>{{ $s->operation_type === 'rent' ? '/m²/mes' : '/m²' }}</td>
                <td style="color:var(--text-muted);">${{ number_format($s->price_m2_low) }} – ${{ number_format($s->price_m2_high) }}</td>
                <td>{{ $s->sample_size }} · {{ $s->fuentes }} portal(es)</td>
                <td>{{ $s->anterior_avg ? '$' . number_format($s->anterior_avg) : '—' }}</td>
                <td>@if($cambio !== null)<span class="{{ $cambio >= 0 ? 'cierre-sube' : 'cierre-baja' }}">{{ $cambio >= 0 ? '+' : '' }}{{ $cambio }}%</span>@else — @endif</td>
                <td style="font-size:.76rem;color:#92400e;">{{ $s->retenido_motivo }}</td>
                <td>@include('admin.market._verif', ['v' => $verif["{$s->market_zone_id}|{$s->operation_type}|{$s->property_type}"] ?? null])</td>
                <td>
                    @if($s->sample_size >= \App\Models\MarketZoneSnapshot::MIN_PUBLICAR)
                    <form method="POST" action="{{ route('admin.market.cierre.publicar', $s) }}">@csrf<button class="btn btn-sm btn-outline" style="color:#15803d;border-color:#86efac;">Publicar</button></form>
                    @endif
                </td>
            </tr>
            @endforeach
            </tbody>
        </table>
        @endif
    </div>
</div>

<div class="card" style="margin-bottom:1rem;">
    <div class="card-header"><h3>Publicados este mes</h3></div>
    <div class="card-body" style="padding:0;overflow-x:auto;">
        @if($publicados->isEmpty())
        <p style="padding:1rem;color:var(--text-muted);font-size:.85rem;margin:0;">Todavía nada.</p>
        @else
        <table class="cierre-tabla">
            <thead><tr><th>Zona</th><th>Casilla</th><th>Dato</th><th>Mitad central</th><th>Anuncios</th><th>Antes</th><th>Verificación</th><th>Publicado</th></tr></thead>
            <tbody>
            @foreach($publicados as $s)
            <tr>
                <td>{{ $s->zone->name ?? '—' }}</td>
                <td>{{ $ops[$s->operation_type] }} · {{ $tipos[$s->property_type] ?? $s->property_type }} · {{ $edades[$s->age_category] ?? $s->age_category }}</td>
                <td><strong>${{ number_format($s->price_m2_avg) }}</strong></td>
                <td style="color:var(--text-muted);">${{ number_format($s->price_m2_low) }} – ${{ number_format($s->price_m2_high) }}</td>
                <td>{{ $s->sample_size }} · {{ $s->fuentes }} portal(es)</td>
                <td>{{ $s->anterior_avg ? '$' . number_format($s->anterior_avg) : '—' }}</td>
                <td>@include('admin.market._verif', ['v' => $verif["{$s->market_zone_id}|{$s->operation_type}|{$s->property_type}"] ?? null])</td>
                <td style="font-size:.76rem;color:var(--text-muted);">{{ $s->publicado_at?->format('d/m H:i') }}{{ $s->validated_by ? ' · ' . $s->validated_by : ' · automático' }}</td>
            </tr>
            @endforeach
            </tbody>
        </table>
        @endif
    </div>
</div>

<div class="card">
    <div class="card-header"><h3>Últimos trabajos</h3></div>
    <div class="card-body" style="font-size:.78rem;">
        @forelse($runs as $r)
        <div style="padding:.25rem 0;border-bottom:1px solid var(--border);">
            <strong>{{ $r->created_at->format('d/m H:i') }}</strong> · {{ $zonas[$r->market_zone_id] ?? 'zona ' . $r->market_zone_id }} · {{ $ops[$r->operation_type] ?? $r->operation_type }} · {{ $tipos[$r->property_types[1] ?? ''] ?? '' }} ·
            <span style="color:{{ $r->status === 'done' ? '#15803d' : ($r->status === 'failed' ? '#b91c1c' : '#1d4ed8') }}">{{ $r->status }}</span>
            @php $res = json_decode((string) $r->error_msg, true); @endphp
            <span style="color:var(--text-muted);"> {{ is_array($res) ? ($res['anuncios'] ?? 0) . ' anuncios · ' . ($res['nuevos'] ?? 0) . ' nuevos · ' . ($res['bajaron_precio'] ?? 0) . ' bajaron de precio · ~$' . ($res['costo'] ?? 0) . ' USD' : \Illuminate\Support\Str::limit($r->error_msg, 160) }}</span>
        </div>
        @empty
        <p style="color:var(--text-muted);margin:0;">Todavía no corre ningún trabajo este mes.</p>
        @endforelse
    </div>
</div>
@endsection
