@extends('movil._layout')
@section('titulo', 'Hoy te toca')
@section('contenido')
    @include('movil._avisos_box')
    <form method="GET" action="{{ route('movil.hoy') }}" style="margin-bottom:14px;">
        <input type="search" name="q" value="{{ $buscar }}" placeholder="🔎 Nombre, teléfono, L123 o la referencia de una carta">
    </form>
    <a class="btn blanco" href="{{ route('movil.whatsapp') }}" style="margin-top:-4px;">📥 Me escribieron por WhatsApp</a>
    @if($buscar !== '')
        <div class="titulo">Lo que encontré</div>
        @forelse($encontrados as $e)
            <a class="tarjeta" href="{{ $e['url'] }}"><div class="nom">{{ $e['nombre'] }}</div><div class="lin">{{ $e['linea'] }}</div></a>
        @empty
            <div class="caja">No encontré a nadie con ese nombre.</div>
        @endforelse
        <a class="btn gris" href="{{ route('movil.hoy') }}">Volver a mi lista</a>
    @else
        @if($citas->count())
            <div class="titulo" style="margin-top:0;">📅 Citas de hoy</div>
            @foreach($citas as $c)
                @php([$estTxt, $estColor] = \App\Support\SeguimientoMovil::estadoCita($c))
                <a class="tarjeta" href="{{ route('movil.visita', $c) }}" style="border-left:5px solid {{ $estColor }};">
                    @if($c->property?->cover_photo_url)<img src="{{ $c->property->cover_photo_url }}" alt="" loading="lazy" class="mini">@endif
                    <div class="nom">{{ $c->scheduled_at->format('g:i a') }} · {{ \App\Support\SeguimientoMovil::nombre($c->contactName() ?? 'Visitante') }}</div>
                    <div class="lin">{{ \Illuminate\Support\Str::limit($c->property?->title ?? 'Visita', 60) }}</div>
                    <div class="cuando" style="color:{{ $estColor }};font-weight:700;">{{ $estTxt }}</div>
                </a>
            @endforeach
            <div class="titulo">Te toca</div>
        @endif
        @forelse($items as $i)
            <a class="tarjeta {{ $i['urgente'] ? 'urgente' : '' }}" href="{{ $i['url'] }}">
                @if(! empty($i['foto']))<img src="{{ $i['foto'] }}" alt="" loading="lazy" class="mini">@endif
                <div class="nom">{{ $i['nombre'] }}</div>
                <div class="lin">{{ $i['linea'] }}</div>
                @if(! empty($i['detalle']))<div class="det">{{ $i['detalle'] }}</div>@endif
                @if(! empty($i['origen']))<div class="ori">{{ $i['origen'] }}</div>@endif
                @if(! empty($i['solo_correo']))<div class="cuando" style="color:#b45309;font-weight:700;">📵 Solo dejó correo</div>@endif
                <div class="cuando">{{ $i['cuando'] }}@if($i['sin_responsable']) · <strong>sin responsable</strong>@endif</div>
                <div class="acc">👉 {{ $i['accion'] }}</div>
            </a>
        @empty
            <div class="caja" style="text-align:center;font-size:17px;font-weight:700;padding:26px 16px;">Hoy no te toca nadie más 👏</div>
        @endforelse
    @endif
@endsection
