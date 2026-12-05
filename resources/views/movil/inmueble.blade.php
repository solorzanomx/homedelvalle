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
    {{-- ⭐ Lo que opinan las visitas (2026-12-05) --}}
    @php
        $op = \App\Support\OpinionesInmueble::para($p);
    @endphp
    @if($op['opiniones']->isNotEmpty())
        <div class="titulo">⭐ Lo que opinan ({{ $op['opiniones']->count() }} de {{ $op['visitas'] }} visitas)</div>
        <div class="caja" style="font-size:15px;">
            <div style="font-weight:700;">{{ \App\Support\OpinionesInmueble::termometro($op) }}</div>
            @if($op['resumen']['frase'])<div style="color:#475569;margin-top:4px;">{{ $op['resumen']['frase'] }}</div>@endif
            @if($op['menciones']->isNotEmpty())<div style="margin-top:6px;">Mencionan: {{ $op['menciones']->take(4)->map(fn ($m) => $m['texto'] . ' (' . $m['n'] . ')')->implode(' · ') }}</div>@endif
            @if($op['precio_sugerido'])<div style="margin-top:4px;">💲 Lo verían bien en <strong>${{ number_format($op['precio_sugerido']['mediana']) }}</strong></div>@endif
            @if($op['senal_precio'])<div style="color:#b91c1c;font-weight:700;margin-top:6px;">⚠ Señal de precio: las más recientes lo sienten alto.</div>@endif
            @foreach($op['opiniones']->take(5) as $v)
                <div style="padding:8px 0;border-top:1px solid #f1f5f9;margin-top:6px;">
                    <strong>{{ \App\Support\OpinionesInmueble::REACCION[$v->visitor_reaction] ?? 'Opinó' }}</strong>{{ $v->price_perception ? ' · precio ' . (\App\Support\OpinionesInmueble::PRECIO[$v->price_perception] ?? '') : '' }}
                    <span style="color:#94a3b8;font-size:13px;">· {{ $v->feedback_submitted_at->locale('es')->isoFormat('D MMM') }}</span>
                    @if($v->visitor_comment)<div style="font-style:italic;color:#334155;">«{{ $v->visitor_comment }}»</div>@endif
                    @if($v->comentario_visita)<div style="color:#475569;">📝 En la visita: {{ $v->comentario_visita }}</div>@endif
                </div>
            @endforeach
        </div>
    @endif
    @if($op['pendientes']->isNotEmpty())
        <div style="font-size:14px;color:#92400e;margin:-4px 2px 10px;">{{ $op['pendientes']->count() }} {{ $op['pendientes']->count() === 1 ? 'visita aún no responde' : 'visitas aún no responden' }} el cuestionario: ábrela abajo para recordarle.</div>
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
