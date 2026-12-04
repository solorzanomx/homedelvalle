@extends('movil._layout')
@section('titulo', 'Avisos')
@section('atras', route('movil.hoy'))
@section('contenido')
    @if(! $configurado)
        <div class="caja">Los avisos todavía no están configurados en el servidor.</div>
    @else
        @include('movil._avisos_box')
        <div class="caja" style="font-size:15px;color:#475569;">
            {{ $telefonos ? 'Avisos activos en ' . $telefonos . ($telefonos === 1 ? ' teléfono.' : ' teléfonos.') : 'Todavía no activas los avisos en ningún teléfono.' }}
        </div>
        <div class="titulo">¿Qué avisos quieres?</div>
        <form method="POST" action="{{ route('movil.avisos.guardar') }}" class="caja">@csrf
            @foreach($tipos as $k => $l)
                <label style="display:flex;align-items:center;gap:12px;padding:10px 0;border-bottom:1px solid #f1f5f9;">
                    <input type="checkbox" name="{{ $k }}" value="1" @checked(\App\Support\AvisosPush::quiere($u, $k)) style="width:22px;height:22px;">
                    <span>{{ $l }}</span>
                </label>
            @endforeach
            <button class="btn azul" type="submit" style="margin:12px 0 0;">Guardar</button>
        </form>
        @if($telefonos)
            <form method="POST" action="{{ route('movil.push.probar') }}">@csrf<button class="btn blanco" type="submit">Mandarme un aviso de prueba</button></form>
        @endif
    @endif
@endsection
