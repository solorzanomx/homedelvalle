@extends('layouts.app-sidebar')
@section('title', 'Inmuebles24')
{{-- Inmuebles24: reportes de Rendimiento (2026-12-03, docs/funcionalidades/inmuebles24-reportes.md). La tabla lleva
     data-* estables para el skill "Actualizar Inmuebles24" de Claude Desktop (no cambiar sin actualizar el skill). --}}
@section('content')
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">Inmuebles24</div>
            <div class="ui-franja-sub">Rendimiento de cada anuncio (exposición, visualizaciones, consultas). Alimenta "La promoción de tu inmueble" del dueño y su resumen semanal.</div>
        </div>
        <div class="ui-acciones-franja"><a href="{{ route('properties.index') }}" class="btn btn-outline">← Propiedades</a></div>
    </div>
</div>

@if($errors->any())
<div class="card" style="margin-bottom:1rem;border-color:#fecaca;" data-i24-errores>
    <div class="card-body" style="color:#b91c1c;font-size:.85rem;">@foreach($errors->all() as $e)<div>⚠️ {{ $e }}</div>@endforeach</div>
</div>
@endif

@if($resultados)
<div class="card" style="margin-bottom:1rem;" id="i24-resultados">
    <div class="card-header"><strong>Resultado de la importación</strong></div>
    <div class="card-body" style="padding:.5rem 1rem;">
        @foreach($resultados as $r)
            <div data-i24-resultado data-ok="{{ $r['ok'] ? 1 : 0 }}" style="display:flex;gap:.6rem;padding:.4rem 0;border-bottom:1px solid var(--border);font-size:.85rem;">
                <span>{{ $r['ok'] ? '✅' : '⚠️' }}</span>
                <div><strong>{{ $r['propiedad'] ?? $r['archivo'] }}</strong> · {{ $r['texto'] }} <span style="color:var(--text-muted);font-size:.75rem;">({{ $r['archivo'] }})</span></div>
            </div>
        @endforeach
    </div>
</div>
@endif

<div class="card" style="margin-bottom:1rem;">
    <div class="card-body">
        <form method="POST" action="{{ route('properties.inmuebles24.subir') }}" enctype="multipart/form-data" id="i24-form" style="display:flex;gap:.75rem;flex-wrap:wrap;align-items:center;">
            @csrf
            <input type="file" name="files[]" id="i24-files" accept=".xlsx" multiple required class="form-input" style="max-width:420px;">
            <button type="submit" class="btn btn-primary">Subir reportes</button>
            <span class="form-hint" style="margin:0;">Puedes subir todos juntos: cada archivo se asigna solo a su propiedad por el número del anuncio.</span>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header"><strong>Anuncios</strong><span style="margin-left:auto;font-size:.78rem;color:var(--text-muted);">{{ $props->count() }} con código de Inmuebles24</span></div>
    <div class="card-body" style="padding:0;">
        <table class="table" style="width:100%;" id="i24-anuncios">
            <thead><tr><th style="text-align:left;">Propiedad</th><th>Estado</th><th>Código</th><th>Datos hasta</th><th></th></tr></thead>
            <tbody>
            @forelse($props as $p)
                @php $u = $ultimas[$p->id] ?? null; $hasta = $u?->hasta ? \Carbon\Carbon::parse($u->hasta) : null; $atrasado = $p->status === 'available' && (! $hasta || $hasta->lt(now()->subDays(8))); @endphp
                <tr data-i24-anuncio data-property-id="{{ $p->id }}" data-posting-id="{{ preg_replace('/\D/', '', $p->inmuebles24_ad_code) }}" data-status="{{ $p->status }}" data-hasta="{{ $hasta?->toDateString() }}" data-pendiente="{{ $atrasado ? 1 : 0 }}">
                    <td><a href="{{ route('properties.show', $p) }}">{{ $p->title }}</a></td>
                    <td style="text-align:center;font-size:.8rem;">{{ \App\Models\Property::STATUSES[$p->status] ?? $p->status }}</td>
                    <td style="text-align:center;font-family:monospace;">{{ $p->inmuebles24_ad_code }}</td>
                    <td style="text-align:center;font-size:.82rem;{{ $atrasado ? 'color:#b45309;font-weight:600;' : '' }}">{{ $hasta ? $hasta->format('d/m/Y') : 'Sin datos' }}@if($u) <span style="color:var(--text-muted);font-weight:400;">({{ $u->semanas }} sem.)</span>@endif</td>
                    <td style="text-align:right;"><a href="https://www.inmuebles24.com/panel/desempeno?postingId={{ preg_replace('/\D/', '', $p->inmuebles24_ad_code) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline">Desempeño ↗</a></td>
                </tr>
            @empty
                <tr><td colspan="5" style="text-align:center;padding:1.5rem;color:var(--text-muted);">Ninguna propiedad tiene código de Inmuebles24. Captúralo en la propiedad → Editar → Fotos y anuncio.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
<p class="form-hint" style="margin-top:.75rem;">Cómo bajar el reporte a mano: "Desempeño ↗" (ábrelo en pestaña nueva) → "Ver Estadísticas" → ícono de descarga. O pídele a Claude Desktop: "Actualiza Inmuebles24".</p>
@endsection
