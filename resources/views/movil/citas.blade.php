@extends('movil._layout')
@section('titulo', 'Citas')
@section('contenido')
    {{-- Citas (2026-12-04, docs/funcionalidades/seguimiento-movil.md) --}}
    <div class="chips">
        <a href="{{ route('movil.citas', ['todas' => $todas ? 1 : null]) }}" class="{{ $f === 'proximas' ? 'on' : '' }}">Próximas</a>
        <a href="{{ route('movil.citas', ['f' => 'por_cerrar', 'todas' => $todas ? 1 : null]) }}" class="{{ $f === 'por_cerrar' ? 'on' : '' }}">Por cerrar @if($nPorCerrar)<strong style="background:#f59e0b;color:#fff;border-radius:99px;padding:0 7px;margin-left:3px;">{{ $nPorCerrar }}</strong>@endif</a>
        <a href="{{ route('movil.citas', ['f' => 'pasadas', 'todas' => $todas ? 1 : null]) }}" class="{{ $f === 'pasadas' ? 'on' : '' }}">Pasadas</a>
        <a href="{{ route('movil.citas', ['f' => $f, 'todas' => $todas ? null : 1]) }}" class="{{ $todas ? 'on' : '' }}">{{ $todas ? 'De todo el equipo' : 'Del equipo' }}</a>
    </div>
    @forelse($grupos as $titulo => $lista)
        <div class="titulo">{{ $titulo }}</div>
        @foreach($lista as $c)
            @php([$estTxt, $estColor] = \App\Support\SeguimientoMovil::estadoCita($c))
            <a class="tarjeta" href="{{ route('movil.visita', $c) }}" style="border-left:5px solid {{ $estColor }};">
                @if($c->property?->cover_photo_url)<img src="{{ $c->property->cover_photo_url }}" alt="" loading="lazy" class="mini">@endif
                <div class="nom">{{ $c->scheduled_at->isToday() || $c->scheduled_at->isTomorrow() ? '' : ucfirst($c->scheduled_at->locale('es')->isoFormat('ddd D MMM')) . ' · ' }}{{ $c->scheduled_at->format('g:i a') }} · {{ \App\Support\SeguimientoMovil::nombre($c->contactName() ?? 'Visitante') }}</div>
                <div class="lin">{{ \Illuminate\Support\Str::limit($c->property?->title ?? 'Visita', 60) }}</div>
                <div class="cuando" style="color:{{ $estColor }};font-weight:700;">{{ $estTxt }}</div>
            </a>
        @endforeach
    @empty
        <div class="vacio">{{ $f === 'por_cerrar' ? 'No hay visitas por cerrar 👏' : 'No hay citas aquí.' }}</div>
    @endforelse
@endsection
