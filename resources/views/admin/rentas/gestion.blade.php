@extends('layouts.app-sidebar')
@section('title', 'Rentadas')

@section('content')
{{-- Encabezado con el sistema de diseño (docs/funcionalidades/sistema-diseno.md, 2026-12-15) --}}
<x-ui.franja titulo="Rentadas" sub="Contratos firmados: pagos, renovaciones y salidas.">
    <x-slot:derecha>
        <a href="{{ route('admin.rentas.activas') }}" class="ui-pildora" style="background:rgba(255,255,255,.1);color:#fff;text-decoration:none;padding:.4rem .8rem;font-size:.78rem">← En renta</a>
    </x-slot:derecha>
    <div class="ui-franja-cifras" style="gap:.5rem 1.8rem">
        <div class="ui-franja-cifra"><div class="ui-lbl">Rentas activas</div><div class="ui-num sm" style="color:#6ee7b7">{{ $stats['activas'] }}</div></div>
        <div class="ui-franja-cifra"><div class="ui-lbl">Por renovar</div><div class="ui-num sm" style="color:{{ $stats['renovacion'] ? '#fcd34d' : '#fff' }}">{{ $stats['renovacion'] }}</div><div class="ui-sub" style="color:rgba(255,255,255,.6)">vencen en menos de 60 días</div></div>
        <div class="ui-franja-cifra"><div class="ui-lbl">Salidas programadas</div><div class="ui-num sm" style="color:{{ $stats['moveout'] ? '#93c5fd' : '#fff' }}">{{ $stats['moveout'] }}</div></div>
    </div>
</x-ui.franja>

{{-- Tabs — vanilla JS, sin Alpine ─────────────────────────────────────────────── --}}
<div style="background:#fff;border:1px solid #eef1f5;border-radius:16px;overflow:hidden;">

    {{-- Tab nav --}}
    <div style="display:flex;border-bottom:1px solid #e2e8f0;background:#f8fafc;">
        @php
        $tabs = [
            'activas'    => 'Activas (' . $stats['activas'] . ')',
            'renovacion' => '⏰ Renovación (' . $stats['renovacion'] . ')',
            'moveout'    => 'Move-out (' . $stats['moveout'] . ')',
            'cerradas'   => 'Cerradas',
        ];
        @endphp
        @foreach($tabs as $key => $lbl)
        <button
            onclick="switchTab('{{ $key }}')"
            id="tab-btn-{{ $key }}"
            style="padding:.75rem 1.25rem;font-size:.8rem;font-weight:600;background:none;border:none;border-bottom:2px solid transparent;cursor:pointer;color:#64748b;transition:all .15s;white-space:nowrap;"
        >{{ $lbl }}</button>
        @endforeach
    </div>

    {{-- Tab panels --}}
    @foreach(['activas' => $activas, 'renovacion' => $renovacion, 'moveout' => $moveout, 'cerradas' => $cerradas] as $key => $rentas)
    <div id="tab-{{ $key }}" style="display:none;">
        @php
        $emptyMessages = [
            'activas'    => 'No hay rentas activas.',
            'renovacion' => 'No hay contratos próximos a vencer.',
            'moveout'    => 'No hay salidas programadas.',
            'cerradas'   => 'Sin rentas cerradas aún.',
        ];
        @endphp
        @include('admin.rentas._tabla-rentas', ['rentas' => $rentas, 'empty' => $emptyMessages[$key]])
    </div>
    @endforeach

</div>

@endsection

@section('scripts')
<script>
function switchTab(name) {
    // Ocultar todos los panels
    ['activas','renovacion','moveout','cerradas'].forEach(function(t) {
        var panel = document.getElementById('tab-' + t);
        var btn   = document.getElementById('tab-btn-' + t);
        if (panel) panel.style.display = 'none';
        if (btn) {
            btn.style.color = '#64748b';
            btn.style.borderBottomColor = 'transparent';
            btn.style.background = 'none';
        }
    });
    // Mostrar el seleccionado
    var active = document.getElementById('tab-' + name);
    var activeBtn = document.getElementById('tab-btn-' + name);
    if (active) active.style.display = 'block';
    if (activeBtn) {
        activeBtn.style.color = '#1D4ED8';
        activeBtn.style.borderBottomColor = '#1D4ED8';
        activeBtn.style.background = '#fff';
    }
}
// Activar tab inicial
document.addEventListener('DOMContentLoaded', function() { switchTab('activas'); });
</script>
@endsection
