@extends('movil._layout')
@section('titulo', 'Clientes')
@section('contenido')
    <form method="GET"><input type="hidden" name="f" value="{{ $f }}"><input type="search" name="q" value="{{ $buscar }}" placeholder="🔎 Buscar por nombre, teléfono o correo" style="margin-bottom:10px;"></form>
    <div class="chips">
        <a href="{{ route('movil.clientes', ['f' => 'mios']) }}" class="{{ $f === 'mios' ? 'on' : '' }}">Míos</a>
        <a href="{{ route('movil.clientes', ['f' => 'todos']) }}" class="{{ $f === 'todos' ? 'on' : '' }}">Todos</a>
    </div>
    @forelse($clientes as $c)
        <a class="tarjeta" href="{{ route('movil.cliente', $c) }}">
            <div class="nom">{{ \App\Support\SeguimientoMovil::nombre($c->name) }}</div>
            <div class="lin">{{ collect((array) $c->interest_types)->map(fn ($i) => ['venta' => 'Vende', 'compra' => 'Compra', 'renta_propietario' => 'Renta su inmueble', 'renta_inquilino' => 'Busca rentar'][$i] ?? null)->filter()->implode(' · ') ?: 'Cliente' }}</div>
            <div class="cuando">{{ $c->phone ?: 'Sin teléfono' }}@if($f === 'todos' && $c->assignedUser) · {{ $c->assignedUser->name }}@endif</div>
        </a>
    @empty
        <div class="vacio">{{ $f === 'mios' ? 'Todavía no tienes clientes asignados.' : 'No encontré clientes.' }}</div>
    @endforelse
@endsection
