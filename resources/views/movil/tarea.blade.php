@extends('movil._layout')
@section('titulo', 'Pendiente')
@section('atras', route('movil.hoy'))
@section('contenido')
    <div class="caja">
        <div style="font-size:18px;font-weight:700;">{{ $t->title }}</div>
        @if($t->descripcion_limpia !== '')<div style="margin-top:8px;white-space:pre-line;">{!! preg_replace('~(https?://\S+)~', '<a href="$1">Abrir enlace</a>', e($t->descripcion_limpia)) !!}</div>@endif
    </div>
    @if($t->wa_url)<a class="btn verde" href="{{ $t->wa_url }}" target="_blank" rel="noopener">💬 Abrir WhatsApp con el mensaje</a>@endif
    <form method="POST" action="{{ route('movil.tarea.hecha', $t) }}">@csrf<button class="btn {{ $t->wa_url ? 'gris' : 'verde' }}" type="submit">✓ Ya lo hice</button></form>
    @if($t->client_id)<a class="btn gris" href="{{ route('movil.cliente', $t->client_id) }}">Ver a la persona</a>@endif
@endsection
