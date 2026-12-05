@extends('movil._layout')
@section('titulo', 'Leads')
@section('contenido')
    <form method="GET"><input type="hidden" name="f" value="{{ $f }}"><input type="search" name="q" value="{{ $buscar }}" placeholder="🔎 Buscar por nombre o teléfono" style="margin-bottom:10px;"></form>
    <div class="chips">
        @foreach(['mios' => 'Míos y sin asignar', 'nuevos' => 'Nuevos', 'hoy' => 'Toca hoy', 'sin_respuesta' => 'Sin respuesta', 'todos' => 'Todos', 'cerrados' => 'Cerrados'] as $k => $l)
            <a href="{{ route('movil.leads', ['f' => $k]) }}" class="{{ $f === $k ? 'on' : '' }}">{{ $l }}</a>
        @endforeach
    </div>
    @forelse($leads as $l)
        @php($ctx = \App\Support\SeguimientoMovil::contexto($l))
        <a class="tarjeta" href="{{ route('movil.lead', $l) }}">
            @if($ctx['foto'])<img src="{{ $ctx['foto'] }}" alt="" loading="lazy" class="mini">@endif
            <div class="nom">{{ \App\Support\SeguimientoMovil::nombre($l->full_name) }}</div>
            <div class="lin">{{ \App\Support\LeadResumen::queQuiere($l) }}</div>
            @if($ctx['detalle'])<div class="det">{{ $ctx['detalle'] }}</div>@endif
            <div class="ori">{{ $ctx['origen'] }}</div>
            @if($ctx['solo_correo'])<div class="cuando" style="color:#b45309;font-weight:700;">📵 Solo dejó correo</div>@endif
            <div class="cuando">
                Llegó {{ $l->created_at->locale('es')->diffForHumans() }}
                @if($l->status === 'lost') · cerrado @elseif($l->next_follow_up_at) · seguimiento {{ $l->next_follow_up_at->isPast() ? 'atrasado' : $l->next_follow_up_at->locale('es')->isoFormat('D MMM') }} @endif
                @unless($l->assigned_to) · <strong>sin responsable</strong> @endunless
            </div>
        </a>
    @empty
        <div class="vacio">No hay leads aquí.</div>
    @endforelse
@endsection
