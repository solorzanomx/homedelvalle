@extends('layouts.app-sidebar')
@section('title', 'Guías y herencias')

@section('content')
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<div class="ui-franja">
    <div class="ui-franja-top">
        <div>
            <div class="ui-franja-titulo">Guías y seguimiento de herencias</div>
            <div class="ui-franja-sub">Material de apoyo por situación y cómo avanzan los leads de herencia según el canal.</div>
        </div>
        <div class="ui-acciones-franja"><a href="{{ route('admin.form-submissions.index') }}" class="btn btn-outline">← Bandeja de leads</a></div>
    </div>
</div>

@if(session('success'))<div style="background:#ecfdf5;border:1px solid #a7f3d0;border-radius:8px;padding:.7rem 1rem;margin-bottom:1rem;color:#065f46;font-size:.85rem">{{ session('success') }}</div>@endif
@if(session('error'))<div style="background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:.7rem 1rem;margin-bottom:1rem;color:#b91c1c;font-size:.85rem">{{ session('error') }}</div>@endif

<div class="card" style="margin-bottom:1rem;">
    <div class="card-header"><h3>Guías por situación</h3></div>
    <div class="card-body" style="padding:0;">
        <table class="data-table">
            <thead><tr><th>Guía</th><th>Se le manda a</th><th>Estado</th><th></th></tr></thead>
            <tbody>
            @foreach(\App\Support\GuiasLeads::GUIAS as $slug => $g)
                @php $ok = \App\Support\GuiasLeads::validada($slug); @endphp
                <tr>
                    <td><strong>{{ $g['titulo'] }}</strong></td>
                    <td style="font-size:.82rem;color:var(--text-muted)">{{ $g['para'] }}</td>
                    <td>{!! $ok ? '<span style="color:#15803d;font-weight:600">✓ Validada · se ofrece</span>' : '<span style="color:#b45309;font-weight:600">En revisión · no se ofrece</span>' !!}</td>
                    <td style="white-space:nowrap">
                        <a href="{{ route('admin.form-submissions.guias.ver', $slug) }}" target="_blank" class="btn btn-outline btn-sm">Ver PDF</a>
                        @if($slug !== 'herencia-sin-testamento')
                        <form method="POST" action="{{ route('admin.form-submissions.guias.validar', $slug) }}" style="display:inline">@csrf
                            <input type="hidden" name="validada" value="{{ $ok ? 0 : 1 }}">
                            <button class="btn btn-sm {{ $ok ? 'btn-outline' : 'btn-primary' }}">{{ $ok ? 'Volver a revisión' : 'Marcar validada' }}</button>
                        </form>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <p style="font-size:.75rem;color:var(--text-muted);padding:.6rem 1rem;">Revisa cada guía nueva con tu notario antes de marcarla validada. Mientras está en revisión, a ese lead se le ofrece «Herencia sin testamento». La respuesta con IA y la nutrición mandan la guía que le toca a cada lead según la calculadora.</p>
    </div>
</div>

<div class="card">
    <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;">
        <h3>Herencias: cómo avanzan por canal (últimos {{ $dias }} días · {{ $med['total'] }} leads)</h3>
        <span style="font-size:.8rem;">@foreach([30, 90, 180] as $d)<a href="?dias={{ $d }}" style="margin-left:.5rem;{{ $d === $dias ? 'font-weight:700' : '' }}">{{ $d }} d</a>@endforeach</span>
    </div>
    <div class="card-body" style="padding:0;">
        <table class="data-table">
            <thead><tr><th>Canal</th><th>Leads</th><th>Contestaron</th><th>Abrieron una guía</th><th>Cita o cliente</th></tr></thead>
            <tbody>
            @php $pct = fn ($a, $b) => $b ? round($a * 100 / $b) . '%' : '—'; @endphp
            @forelse($med['filas'] as $f)
                <tr><td>{{ $f['nombre'] }}</td><td>{{ $f['leads'] }}</td>
                    <td>{{ $f['contestaron'] }} <span style="color:var(--text-muted)">({{ $pct($f['contestaron'], $f['leads']) }})</span></td>
                    <td>{{ $f['abrieron'] }} <span style="color:var(--text-muted)">({{ $pct($f['abrieron'], $f['leads']) }})</span></td>
                    <td>{{ $f['cita'] }} <span style="color:var(--text-muted)">({{ $pct($f['cita'], $f['leads']) }})</span></td></tr>
            @empty
                <tr><td colspan="5" style="text-align:center;color:var(--text-muted);padding:1.5rem;">Sin leads de herencias en este rango.</td></tr>
            @endforelse
            </tbody>
        </table>
        <div style="padding:.7rem 1rem;font-size:.82rem;">
            <strong>¿Qué piensan hacer con el inmueble?</strong> (pregunta opcional de la calculadora):
            @foreach(['vender' => 'Venderlo', 'conservar' => 'Conservarlo', 'resolver' => 'Solo resolver', 'no_sabemos' => 'Aún no saben', 'sin_respuesta' => 'No respondió'] as $k => $l)
                {{ $l }}: <strong>{{ $med['intencion'][$k] ?? 0 }}</strong>@if(! $loop->last) · @endif
            @endforeach
        </div>
        <div style="padding:0 1rem .7rem;font-size:.82rem;">
            <strong>🧭 En qué paso de la ruta van</strong> (abiertos):
            @foreach(\App\Support\RutaHerencia::PASOS + [6 => ['titulo' => 'Ruta completa / acompañar']] as $n => $paso)
                {{ $n <= 5 ? $n . '. ' : '' }}{{ $paso['titulo'] }}: <strong>{{ $med['pasos'][$n] ?? 0 }}</strong>@if(! $loop->last) · @endif
            @endforeach
        </div>
        <div style="padding:0 1rem .7rem;font-size:.82rem;">
            <strong>🗂 Regularización</strong> (quienes no quieren vender): pidieron propuesta <strong>{{ $med['regularizacion']['propuesta'] }}</strong>
            · contrataron <strong>{{ $med['regularizacion']['contrataron'] }}</strong>
            · cotizado <strong>${{ number_format($med['regularizacion']['cotizado']) }}</strong>
            · contratado <strong>${{ number_format($med['regularizacion']['contratado']) }}</strong>
        </div>
        <p style="font-size:.75rem;color:var(--text-muted);padding:0 1rem .8rem;">Cuando pasen 60 días con datos, compara «Eligió correo» contra «Eligió WhatsApp»: el canal que más llega a cita es el que conviene para nutrir. Registra el canal que prefiere cada lead en su ficha («¿Por dónde prefiere recibir material?»).</p>
    </div>
</div>
@endsection
