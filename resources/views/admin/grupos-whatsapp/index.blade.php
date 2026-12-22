@extends('layouts.app-sidebar')
@section('title', 'Grupos de WhatsApp')

@section('content')
@php $GW = \App\Support\GruposWhatsapp::class; @endphp
{{-- 💬 Grupos de WhatsApp por caso (docs/funcionalidades/grupos-whatsapp.md, 2026-12-22) --}}
<x-ui.franja titulo="Grupos de WhatsApp" sub="Cada caso con su folio y el ícono en el que va, según el Manual de Íconos. Busca por folio («Legal 12») o por inmueble.">
    <x-slot:derecha>
        <form method="GET" style="margin:0;display:flex;gap:.4rem">
            <input type="search" name="q" value="{{ $q }}" placeholder="Folio o inmueble" style="border:0;border-radius:99px;padding:.4rem .8rem;font-size:.8rem">
            <select name="ver" onchange="this.form.submit()" style="background:rgba(255,255,255,.1);color:#fff;border:0;border-radius:99px;padding:.4rem .8rem;font-size:.8rem">
                <option value="activos" style="color:#0f172a" @selected($vista === 'activos')>Activos</option>
                <option value="todos" style="color:#0f172a" @selected($vista === 'todos')>Todos</option>
            </select>
        </form>
    </x-slot:derecha>
</x-ui.franja>

<div class="ui-tarjeta">
    @forelse($grupos as $g)
        @php $e = $GW::estado($g->linea, $g->estado); $alerta = $GW::alerta($g); $url = $GW::url($g); @endphp
        <div style="display:flex;gap:.75rem;align-items:center;padding:.6rem 0;{{ ! $loop->first ? 'border-top:1px solid var(--border,#e5e7eb);' : '' }}">
            <img src="{{ $GW::icono($g->linea, $g->estado) }}" alt="{{ $e['label'] }}" width="44" height="44" style="border-radius:50%;flex-shrink:0">
            <div style="flex:1;min-width:0">
                <div style="font-weight:700">{{ $g->folio }} <span style="font-weight:500;color:#64748b">· {{ $e['label'] }}</span></div>
                <div style="font-size:.8rem;color:#64748b">
                    {{ $g->linea === 'inmobiliaria' ? ($g->inmueble ?: 'Sin inmueble') : 'Legal' }}
                    · {{ $g->responsable?->name ?? 'Sin responsable' }}
                    · desde {{ ($g->estado_desde ?? $g->created_at)->locale('es')->isoFormat('D MMM') }}
                </div>
                @if($alerta)<div style="font-size:.78rem;color:#92400e;margin-top:.15rem">⏰ {{ $alerta }}</div>@endif
            </div>
            @if($url)<a href="{{ $url }}#gw" class="btn btn-sm btn-outline">Abrir caso</a>@endif
        </div>
    @empty
        <div style="color:#64748b;font-size:.9rem;padding:.5rem 0">
            {{ $q !== '' ? 'Ningún grupo con «' . $q . '».' : 'Todavía no hay grupos. El folio se asigna desde la tarjeta 💬 Grupo de WhatsApp en la ficha del lead, del cliente o de la operación de venta.' }}
        </div>
    @endforelse
</div>
@endsection
