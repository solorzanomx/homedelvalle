@extends('movil._layout')
@section('titulo', 'Pendiente')
@section('atras', route('movil.hoy'))
@section('contenido')
    <div class="caja">
        <div style="font-size:22px;font-weight:800;">{{ $t->title }}</div>
        @if($t->description)<div style="margin-top:8px;white-space:pre-line;">{!! preg_replace('~(https?://\S+)~', '<a href="$1">Abrir enlace</a>', e($t->description)) !!}</div>@endif
    </div>
    <form method="POST" action="{{ route('movil.tarea.hecha', $t) }}">@csrf<button class="btn verde" type="submit">✓ Ya lo hice</button></form>
    @if($t->client_id)<a class="btn gris" href="{{ route('movil.cliente', $t->client_id) }}">Ver a la persona</a>@endif
@endsection
