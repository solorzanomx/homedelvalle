@extends('movil._layout')
@section('titulo', 'Avisos')
@section('atras', route('movil.hoy'))
@section('contenido')
    @if(! $configurado)
        <div class="caja">Los avisos todavía no están configurados en el servidor.</div>
    @else
        @include('movil._avisos_box')
        <div class="titulo">Tus teléfonos con avisos</div>
        @forelse($mios as $t)
            <div class="caja" style="display:flex;align-items:center;gap:10px;">
                <div style="flex:1;">
                    <div style="font-weight:700;">📱 {{ $t->nombreTelefono() }}</div>
                    <div style="font-size:14px;color:#64748b;">Activado {{ $t->created_at->locale('es')->isoFormat('D MMM YYYY') }} · Último aviso: {{ $t->ultimo_envio_at ? $t->ultimo_envio_at->locale('es')->diffForHumans() : 'todavía ninguno' }}</div>
                </div>
                <form method="POST" action="{{ route('movil.avisos.quitar', $t) }}">@csrf<button type="submit" style="background:none;border:0;color:#b91c1c;font-weight:700;font-size:14px;">Quitar</button></form>
            </div>
        @empty
            <div class="caja" style="font-size:15px;color:#475569;">Todavía no activas los avisos en ningún teléfono.</div>
        @endforelse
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
        @if($equipo->count())
            <div class="titulo">Equipo</div>
            @foreach($equipo as $e)
                <div class="caja">
                    <div style="font-weight:700;">{{ $e['u']->name }}</div>
                    @forelse($e['subs'] as $t)
                        <div style="font-size:14px;color:#475569;margin-top:4px;">📱 {{ $t->nombreTelefono() }} · último aviso {{ $t->ultimo_envio_at ? $t->ultimo_envio_at->locale('es')->diffForHumans() : 'ninguno aún' }}</div>
                    @empty
                        <div style="font-size:14px;color:#b45309;margin-top:4px;">Sin avisos activados</div>
                    @endforelse
                </div>
            @endforeach
        @endif
    @endif
@endsection
