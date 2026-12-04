@extends('movil._layout')
@section('titulo', 'Agendar visita')
@section('atras', $tipo === 'lead' ? route('movil.lead', $id) : route('movil.cliente', $id))
@section('contenido')
    <form method="POST" action="{{ route('movil.agendar.guardar', [$tipo, $id]) }}">@csrf
        <div class="caja" style="font-size:20px;"><strong>{{ $nombre }}</strong></div>

        <div class="titulo">1. ¿Qué inmueble?</div>
        @foreach($props->take(8) as $p)
            <label class="opcion prop" style="display:block;margin-bottom:10px;">
                <input type="radio" name="property_id" value="{{ $p->id }}" @checked(old('property_id', $propia?->id) == $p->id)>
                <span style="text-align:left;">@if($p->cover_photo_url)<img src="{{ $p->cover_photo_url }}" alt="">@endif{{ \Illuminate\Support\Str::limit($p->title, 60) }}</span>
            </label>
        @endforeach

        <div class="titulo">2. ¿Qué día?</div>
        <div class="rejilla">
            @foreach($dias as $d)
                <label class="opcion"><input type="radio" name="dia" value="{{ $d->toDateString() }}" @checked(old('dia') === $d->toDateString())><span>{{ $d->isToday() ? 'Hoy' : ($d->isTomorrow() ? 'Mañana' : ucfirst($d->locale('es')->isoFormat('dddd'))) }}<br><small style="font-weight:600;">{{ $d->locale('es')->isoFormat('D MMM') }}</small></span></label>
            @endforeach
        </div>

        <div class="titulo">3. ¿A qué hora?</div>
        <div class="rejilla">
            @foreach($horas as $h)
                <label class="opcion"><input type="radio" name="hora" value="{{ $h }}" @checked(old('hora') === $h)><span>{{ \Carbon\Carbon::createFromFormat('H:i', $h)->format('g:i a') }}</span></label>
            @endforeach
        </div>

        <button class="btn azul" type="submit" style="margin-top:18px;">✓ Agendar</button>
    </form>
@endsection
