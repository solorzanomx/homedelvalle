@extends('movil._layout')
@section('titulo', 'Agendar visita')
@section('atras', $tipo === 'lead' ? route('movil.lead', $id) : route('movil.cliente', $id))
@section('contenido')
    <form method="POST" action="{{ route('movil.agendar.guardar', [$tipo, $id]) }}">@csrf
        <div class="caja" style="font-size:17px;"><strong>{{ $nombre }}</strong></div>

        <div class="titulo">1. ¿Qué inmueble?</div>
        @foreach($props->take(8) as $p)
            <label class="opcion prop" style="display:block;margin-bottom:10px;">
                <input type="radio" name="property_id" value="{{ $p->id }}" @checked(old('property_id', $propia?->id) == $p->id)>
                <span style="text-align:left;">@if($p->cover_photo_url)<img src="{{ $p->cover_photo_url }}" alt="">@endif{{ \Illuminate\Support\Str::limit($p->title, 60) }}</span>
            </label>
        @endforeach

        @include('movil._dia_hora', ['paso' => 2])

        <button class="btn azul" type="submit" style="margin-top:18px;">✓ Agendar</button>
    </form>
@endsection
