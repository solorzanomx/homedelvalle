@extends('movil._layout')
@section('titulo', \App\Support\SeguimientoMovil::nombre($client->name))
@section('atras', route('movil.hoy'))
@section('contenido')
    <div class="caja">
        <div style="font-size:20px;font-weight:700;">Cliente</div>
        @if($visita)<div style="margin-top:8px;font-weight:800;color:#15803d;">📅 Visita {{ $visita->scheduled_at->locale('es')->isoFormat('dddd D [a las] h:mm a') }}</div>@endif
    </div>
    @if($tel)
        <a class="btn verde" href="{{ route('movil.cliente.whatsapp', $client) }}">💬 Mandar WhatsApp</a>
        <a class="btn blanco" href="{{ route('movil.llamar', ['cliente', $client->id]) }}">📞 Llamar</a>
    @else
        <div class="caja">No tiene teléfono. Revísalo en la versión completa.</div>
    @endif
    <a class="btn gris" href="{{ route('movil.agendar', ['cliente', $client->id]) }}">📅 Agendar una visita</a>

    <div class="titulo">Dejar una nota</div>
    <form method="POST" action="{{ route('movil.nota', ['cliente', $client->id]) }}" class="caja">@csrf
        <textarea name="texto" rows="3" placeholder="Toca aquí y luego el 🎤 del teclado para dictar"></textarea>
        <button class="btn azul" type="submit" style="margin:10px 0 0;">Guardar nota</button>
    </form>
    @if($notas->count())
        <div class="titulo">Lo último</div>
        <div class="caja" style="font-size:17px;">@foreach($notas as $n)<div style="padding:6px 0;border-bottom:1px solid #e2e8f0;">{{ \Illuminate\Support\Str::limit($n->description, 120) }} <span style="color:#94a3b8;">· {{ $n->created_at->locale('es')->diffForHumans() }}</span></div>@endforeach</div>
    @endif
@endsection
