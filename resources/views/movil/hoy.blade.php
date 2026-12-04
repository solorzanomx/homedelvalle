@extends('movil._layout')
@section('titulo', 'Hoy te toca')
@section('contenido')
    @include('movil._avisos_box')
    <form method="GET" action="{{ route('movil.hoy') }}" style="margin-bottom:14px;">
        <input type="search" name="q" value="{{ $buscar }}" placeholder="🔎 Buscar a alguien por nombre">
    </form>
    @if($buscar !== '')
        <div class="titulo">Lo que encontré</div>
        @forelse($encontrados as $e)
            <a class="tarjeta" href="{{ $e['url'] }}"><div class="nom">{{ $e['nombre'] }}</div><div class="lin">{{ $e['linea'] }}</div></a>
        @empty
            <div class="caja">No encontré a nadie con ese nombre.</div>
        @endforelse
        <a class="btn gris" href="{{ route('movil.hoy') }}">Volver a mi lista</a>
    @else
        @forelse($items as $i)
            <a class="tarjeta {{ $i['urgente'] ? 'urgente' : '' }}" href="{{ $i['url'] }}">
                @if(! empty($i['foto']))<img src="{{ $i['foto'] }}" alt="" loading="lazy" class="mini">@endif
                <div class="nom">{{ $i['nombre'] }}</div>
                <div class="lin">{{ $i['linea'] }}</div>
                @if(! empty($i['detalle']))<div class="det">{{ $i['detalle'] }}</div>@endif
                @if(! empty($i['origen']))<div class="ori">{{ $i['origen'] }}</div>@endif
                <div class="cuando">{{ $i['cuando'] }}@if($i['sin_responsable']) · <strong>sin responsable</strong>@endif</div>
                <div class="acc">👉 {{ $i['accion'] }}</div>
            </a>
        @empty
            <div class="caja" style="text-align:center;font-size:17px;font-weight:700;padding:26px 16px;">Hoy no te toca nadie más 👏</div>
        @endforelse
    @endif
@endsection
