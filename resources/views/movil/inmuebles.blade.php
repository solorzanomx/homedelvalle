@extends('movil._layout')
@section('titulo', 'Inmuebles')
@section('contenido')
    <form method="GET"><input type="hidden" name="op" value="{{ $op }}"><input type="search" name="q" value="{{ $buscar }}" placeholder="🔎 Buscar por título, colonia o calle" style="margin-bottom:10px;"></form>
    <div class="chips">
        <a href="{{ route('movil.inmuebles') }}" class="{{ ! $op ? 'on' : '' }}">Todos</a>
        <a href="{{ route('movil.inmuebles', ['op' => 'sale']) }}" class="{{ $op === 'sale' ? 'on' : '' }}">Venta</a>
        <a href="{{ route('movil.inmuebles', ['op' => 'rental']) }}" class="{{ $op === 'rental' ? 'on' : '' }}">Renta</a>
    </div>
    @forelse($props as $p)
        <a class="tarjeta con-foto" href="{{ route('movil.inmueble', $p) }}">
            @if($p->cover_photo_url)<img src="{{ $p->cover_photo_url }}" alt="" loading="lazy">@else<div class="sinfoto"></div>@endif
            <div style="min-width:0;">
                <div class="nom" style="font-size:16px;">${{ number_format($p->operation_type === 'sale' ? $p->price : ($p->monthly_rent_price ?: $p->price)) }}{{ $p->operation_type === 'sale' ? '' : '/mes' }}</div>
                <div class="lin" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $p->title }}</div>
                <div class="cuando">{{ $p->marketColonia?->name ?? \Illuminate\Support\Str::title((string) $p->colony) }} · {{ \App\Models\Property::STATUSES[$p->status] ?? $p->status }}</div>
            </div>
        </a>
    @empty
        <div class="vacio">No encontré inmuebles.</div>
    @endforelse
@endsection
