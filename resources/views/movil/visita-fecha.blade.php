@extends('movil._layout')
@section('titulo', 'Cambiar fecha')
@section('atras', route('movil.visita', $v))
@section('contenido')
    <form method="POST" action="{{ route('movil.visita.fecha.guardar', $v) }}">@csrf
        <div class="caja"><strong>{{ \App\Support\SeguimientoMovil::nombre($v->contactName() ?? 'Visitante') }}</strong><div style="color:#64748b;">{{ $v->property?->title }}</div>
            <div style="margin-top:4px;font-size:15px;">Ahora: {{ ucfirst($v->scheduled_at->locale('es')->isoFormat('dddd D [de] MMMM [a las] h:mm a')) }}</div>
            @if($v->reschedule_message)<div style="margin-top:6px;font-style:italic;">Pidió: «{{ $v->reschedule_message }}»</div>@endif
        </div>
        @include('movil._dia_hora', ['paso' => 1])
        <button class="btn azul" type="submit" style="margin-top:18px;">✓ Cambiar la fecha</button>
    </form>
@endsection
