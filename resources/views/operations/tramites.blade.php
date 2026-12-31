@extends('layouts.app-sidebar')
@section('title', 'Ventas en trámite')

@section('content')
{{-- 🗺 Todas las ventas en trámite (2026-12-31, docs/funcionalidades/ruta-a-la-escritura.md): solo lectura; lo que pide
     atención primero (la firma se correría, no cumplió, atrasado, en riesgo, vencimientos) y luego la firma más próxima. --}}
@php
    $meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
    $fmt = fn ($d) => $d ? $d->day . ' ' . $meses[$d->month - 1] . ' ' . $d->year : 'Sin fecha';
    $tipos = ['infonavit' => 'Infonavit', 'bancario' => 'Crédito bancario', 'contado' => 'Contado'];
@endphp
<x-ui.franja titulo="Ventas en trámite" sub="Cada venta con oferta aceptada, de la oferta a la firma en la notaría. Primero lo que necesita atención.">
    <x-slot:derecha>
        <a href="{{ route('operations.index', ['type' => 'venta']) }}" class="btn btn-outline">&#8592; En venta</a>
    </x-slot:derecha>
</x-ui.franja>

@if($filas->isEmpty())
<div class="card"><div class="card-body" style="padding:2rem;text-align:center;color:var(--text-muted);">No hay ventas con oferta aceptada en trámite.</div></div>
@else
<div class="card"><div class="card-body" style="padding:0;overflow-x:auto;">
    <table class="rt-tabla">
        <thead><tr>
            <th>Venta</th><th>Pago</th><th>Firma</th><th>Holgura</th><th>Necesita atención</th><th>Esperando a</th><th>Avance</th>
        </tr></thead>
        <tbody>
        @foreach($filas as $f)
        @php $rs = $f['rs']; $r = $f['r']; $dias = $r['firma'] ? (int) today()->diffInDays($r['firma'], false) : null; @endphp
        <tr>
            <td style="min-width:220px;"><a href="{{ route('operations.show', $f['op']) }}#ruta" style="font-weight:600;">{{ \Illuminate\Support\Str::limit($f['op']->property->title ?? 'Venta #' . $f['op']->id, 60) }}</a><div class="rt-sub">Venta #{{ $f['op']->id }}</div></td>
            <td>{{ $tipos[$r['tipo']] }}</td>
            <td style="white-space:nowrap;">{{ $fmt($r['firma']) }}@if($dias !== null)<div class="rt-sub">{{ $dias >= 0 ? 'en ' . $dias . ' días' : 'hace ' . abs($dias) . ' días' }}</div>@endif</td>
            <td style="white-space:nowrap;">
                @if($rs['corre_firma'] > 0)<span class="rt-pill rt-p-atrasado">se correría {{ $rs['corre_firma'] }} d</span>
                @elseif($rs['holgura'] !== null)<span class="rt-pill {{ $rs['holgura'] < 5 ? 'rt-p-riesgo' : 'rt-p-hecho' }}">{{ $rs['holgura'] }} días</span>
                @else — @endif
            </td>
            <td style="min-width:240px;">
                @foreach(['incumplidos' => ['incumplido', 'No cumplió'], 'atrasados' => ['atrasado', 'Atrasado'], 'riesgo' => ['riesgo', 'En riesgo']] as $k => [$e, $l])
                    @foreach($rs[$k] as $p)<div><span class="rt-pill rt-p-{{ $e }}">{{ $l }}</span> {{ \Illuminate\Support\Str::limit($p['titulo'], 50) }}</div>@endforeach
                @endforeach
                @if($f['venc'])<div><span class="rt-pill rt-v-pronto">⏳ {{ $f['venc'] }} {{ $f['venc'] == 1 ? 'vencimiento' : 'vencimientos' }}</span></div>@endif
                @if(! $rs['incumplidos'] && ! $rs['atrasados'] && ! $rs['riesgo'] && ! $f['venc'])<span class="rt-sub">Todo en tiempo</span>@endif
            </td>
            <td>{{ $rs['esperando'] ? implode(' · ', $rs['esperando']) : '—' }}</td>
            <td style="white-space:nowrap;">{{ $rs['hechos'] }} de {{ $rs['total'] }}</td>
        </tr>
        @endforeach
        </tbody>
    </table>
</div></div>
@endif
@endsection
