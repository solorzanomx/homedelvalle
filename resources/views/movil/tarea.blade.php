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
    {{-- Con quién es (2026-12-31): la ficha de la app si existe; si no, la del CRM (broker, operación, renta…) --}}
    @if($t->client_id)<a class="btn gris" href="{{ route('movil.cliente', $t->client_id) }}">Ver a la persona</a>
    @elseif($t->form_submission_id)<a class="btn gris" href="{{ route('movil.lead', $t->form_submission_id) }}">Ver el lead</a>
    @elseif($t->property_id && ! $t->operation_id && ! $t->rental_process_id)<a class="btn gris" href="{{ route('movil.inmueble', $t->property_id) }}">Ver el inmueble</a>
    @elseif($d = $t->destino())<a class="btn gris" href="{{ $d['url'] }}">{{ $d['ir'] }}</a>@endif
@endsection
