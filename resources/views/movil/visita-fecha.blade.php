@extends('movil._layout')
@section('titulo', 'Cambiar fecha')
@section('atras', route('movil.visita', $v))
@section('contenido')
    <form method="POST" action="{{ route('movil.visita.fecha.guardar', $v) }}">@csrf
        <div class="caja"><strong>{{ \App\Support\SeguimientoMovil::nombre($v->contactName() ?? 'Visitante') }}</strong><div style="color:#64748b;">{{ $v->property?->title }}</div>
            <div style="margin-top:4px;font-size:15px;">Ahora: {{ ucfirst($v->scheduled_at->locale('es')->isoFormat('dddd D [de] MMMM [a las] h:mm a')) }}</div>
            @if($v->reschedule_message)<div style="margin-top:6px;font-style:italic;">Pidió: «{{ $v->reschedule_message }}»</div>@endif
        </div>
        @if($errors->any())<div class="ok" style="background:#fef2f2;color:#991b1b;">{{ $errors->first() }}</div>@endif
        <div class="titulo">1. ¿Qué día?</div>
        <div class="rejilla">
            @foreach($dias as $d)
                <label class="opcion"><input type="radio" name="dia" value="{{ $d->toDateString() }}" @checked(old('dia') === $d->toDateString())><span>{{ $d->isToday() ? 'Hoy' : ($d->isTomorrow() ? 'Mañana' : ucfirst($d->locale('es')->isoFormat('ddd'))) }}<br><small style="font-weight:600;">{{ $d->locale('es')->isoFormat('D MMM') }}</small></span></label>
            @endforeach
        </div>
        <div class="titulo">2. ¿A qué hora?</div>
        <div class="rejilla">
            @foreach($horas as $h)
                <label class="opcion"><input type="radio" name="hora" value="{{ $h }}" @checked(old('hora') === $h)><span>{{ \Carbon\Carbon::createFromFormat('H:i', $h)->format('g:i a') }}</span></label>
            @endforeach
        </div>
        <label style="display:block;margin-top:10px;font-size:15px;color:#475569;">¿Otra hora? <input type="time" name="otra_hora" value="{{ old('otra_hora') }}" style="width:auto;margin-left:6px;"></label>
        <button class="btn azul" type="submit" style="margin-top:18px;">✓ Cambiar la fecha</button>
    </form>
@endsection
