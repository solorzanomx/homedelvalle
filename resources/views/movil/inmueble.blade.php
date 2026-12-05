@extends('movil._layout')
@section('titulo', 'Inmueble')
@section('atras', route('movil.inmuebles'))
@section('contenido')
    @if($p->photos->count())
        <div class="fotos">@foreach($p->photos->sortBy('sort_order')->take(10) as $f)<img src="{{ $f->url() }}" alt="" loading="lazy">@endforeach</div>
    @endif
    <div class="caja">
        <div style="font-size:20px;font-weight:800;">${{ number_format($p->operation_type === 'sale' ? $p->price : ($p->monthly_rent_price ?: $p->price)) }}{{ $p->operation_type === 'sale' ? '' : ' /mes' }}</div>
        <div style="font-weight:600;margin-top:2px;">{{ $p->title }}</div>
        <div style="color:#64748b;margin-top:2px;">{{ collect([$p->address, $p->interior_number ? 'int. ' . $p->interior_number : null, $p->marketColonia?->name ?? $p->colony])->filter()->implode(', ') }}</div>
        @foreach($p->ganchosVigentes() as $g)<div style="font-size:15px;color:#7c3aed;margin-top:4px;">🎣 {{ $g['texto'] }}</div>@endforeach
    </div>
    <div class="caja">
        @foreach(array_filter([
            'Estado' => \App\Models\Property::STATUSES[$p->status] ?? $p->status,
            'Operación' => \App\Models\Property::OPERATION_TYPES[$p->operation_type] ?? null,
            'Tipo' => \App\Models\Property::PROPERTY_TYPES[$p->property_type] ?? null,
            'Recámaras' => $p->bedrooms, 'Baños' => $p->bathrooms, 'Estacionamientos' => $p->parking,
            'Construcción' => $p->construction_area ? number_format($p->construction_area) . ' m²' : null,
            'Terreno' => $p->lot_area ? number_format($p->lot_area) . ' m²' : null,
            'Piso' => $p->floor_number, 'Mantenimiento' => $p->maintenance_fee ? '$' . number_format($p->maintenance_fee) : null,
        ], fn ($v) => $v !== null && $v !== '') as $k => $v)
            <div class="dato"><span>{{ $k }}</span><span>{{ $v }}</span></div>
        @endforeach
    </div>
    @if($publico)
        <a class="btn verde" href="https://wa.me/?text={{ rawurlencode($p->title . ' — ' . $publico) }}">💬 Compartir por WhatsApp</a>
        @include('movil._compartir_pdf', ['url' => route('movil.inmueble.ficha', $p), 'nombre' => 'Ficha ' . \Illuminate\Support\Str::limit($p->title, 40, '') . '.pdf'])
        <a class="btn blanco" href="{{ $publico }}" target="_blank" rel="noopener">Ver como lo ve el cliente</a>
    @endif
    @if($p->owner)
        <div class="titulo">Propietario</div>
        <div class="caja"><strong>{{ \App\Support\SeguimientoMovil::nombre($p->owner->name) }}</strong></div>
        @if($telDueno)<div class="dos" style="margin-bottom:10px;"><a class="btn blanco" href="https://wa.me/52{{ $telDueno }}">💬 WhatsApp</a><a class="btn blanco" href="tel:+52{{ $telDueno }}">📞 Llamar</a></div>@endif
        <a class="btn gris" href="{{ route('movil.cliente', $p->owner) }}">Ver propietario</a>
    @endif
    @if($visitas->count())
        <div class="titulo">Visitas</div>
        @foreach($visitas as $v)
            <a class="tarjeta" href="{{ route('movil.visita', $v) }}">
                <div class="nom" style="font-size:15px;">{{ \App\Support\SeguimientoMovil::nombre($v->contactName()) }}</div>
                <div class="cuando">{{ ucfirst($v->scheduled_at->locale('es')->isoFormat('ddd D MMM, h:mm a')) }}@if($v->confirmed_at) · confirmada @endif @if($v->visitor_reaction) · {{ ['liked' => '👍 le gustó', 'neutral' => '😐 regular', 'disliked' => '👎 no le gustó'][$v->visitor_reaction] ?? '' }} @endif</div>
            </a>
        @endforeach
    @endif
@endsection
