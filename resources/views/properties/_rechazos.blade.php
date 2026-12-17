{{-- 👎 Lo descartaron N interesados, por motivo (RechazosInmueble, 2026-12-16): señal para hablar del precio o la presentación con el dueño --}}
@php $rz = \App\Support\RechazosInmueble::resumen($property); $M = \App\Models\InmuebleRechazo::MOTIVOS; @endphp
@if($rz['total'] > 0)
<div class="crm-section" id="rechazos">
    <div class="crm-section-header" style="display:flex;justify-content:space-between;align-items:center;">
        <h4>👎 Lo descartaron {{ $rz['total'] }} {{ $rz['total'] === 1 ? 'interesado' : 'interesados' }}</h4>
        <span style="font-size:.78rem;color:var(--text-muted);">siguen buscando: no se les vuelve a ofrecer</span>
    </div>
    <div class="crm-section-body" style="font-size:.84rem;">
        @foreach($rz['motivos'] as $k => $n)<span style="display:inline-block;margin:.15rem .2rem;padding:.12rem .6rem;border-radius:99px;background:{{ $k === 'precio' ? '#fef2f2' : '#f1f5f9' }};color:{{ $k === 'precio' ? '#991b1b' : '#334155' }};font-weight:600;">{{ $M[$k] ?? $k }} · {{ $n }}</span>@endforeach
        @if(($rz['motivos']['precio'] ?? 0) >= 2)
            <div style="margin-top:.45rem;color:#991b1b;">Varios lo descartaron por precio: es un argumento real para revisar el precio con el dueño.</div>
        @endif
        @foreach($rz['notas'] as $x)
            <div style="margin-top:.35rem;color:var(--text-muted);">«{{ $x['nota'] }}» <span style="font-size:.9em;">· {{ mb_strtolower($x['motivo']) }} · {{ $x['fecha']->format('d/m') }}</span></div>
        @endforeach
    </div>
</div>
@endif
