@extends('movil._layout')
@section('titulo', \App\Support\SeguimientoMovil::nombre($client->name))
@section('atras', route('movil.hoy'))
@section('contenido')
    <div class="caja">
        @foreach(array_filter([
            'Teléfono' => $client->whatsapp ?: $client->phone,
            'Correo' => $client->email,
            'Qué hace' => collect((array) $client->interest_types)->map(fn ($i) => ['venta' => 'Vende', 'compra' => 'Compra', 'renta_propietario' => 'Renta su inmueble', 'renta_inquilino' => 'Busca rentar'][$i] ?? null)->filter()->implode(' · '),
            'Presupuesto' => $client->budget_max ? '$' . number_format($client->budget_min ?: 0) . ' – $' . number_format($client->budget_max) : null,
            'Zonas' => $client->zone_of_interest,
            'Responsable' => $client->assignedUser?->name,
        ]) as $k => $v)
            <div class="dato"><span>{{ $k }}</span><span>{{ $v }}</span></div>
        @endforeach
        @if($visita)<div style="margin-top:8px;font-weight:800;color:#15803d;">📅 Visita {{ $visita->scheduled_at->locale('es')->isoFormat('dddd D [a las] h:mm a') }}</div>@endif
    </div>
    @if($tel)
        <div class="dos" style="margin-bottom:10px;">
            <a class="btn verde" href="{{ route('movil.cliente.whatsapp', $client) }}">💬 WhatsApp</a>
            <a class="btn blanco" href="{{ route('movil.llamar', ['cliente', $client->id]) }}">📞 Llamar</a>
        </div>
    @else
        <div class="caja">No tiene teléfono. Revísalo en la versión completa.</div>
    @endif
    <a class="btn gris" href="{{ route('movil.agendar', ['cliente', $client->id]) }}">📅 Agendar una visita</a>
    {{-- 2026-12-06: pedir la reseña al cerrar, cuando el cliente está contento (las reseñas viven en Google) --}}
    @if($tel)
        @php
            $msgResena = 'Hola ' . explode(' ', trim((string) \App\Support\SeguimientoMovil::nombre($client->name)))[0] . ', gracias por confiar en Home del Valle. ¿Nos ayudarías con una reseña en Google? Te toma un minuto y nos ayuda muchísimo: ' . config('services.google_resenas.dejar');
        @endphp
        <a class="btn blanco" href="https://wa.me/52{{ $tel }}?text={{ rawurlencode($msgResena) }}">⭐ Pedir reseña en Google</a>
    @endif

    @if($inmuebles->count())
        <div class="titulo">Sus inmuebles</div>
        @foreach($inmuebles as $p)
            <a class="tarjeta" href="{{ route('movil.inmueble', $p) }}"><div class="nom" style="font-size:15px;">{{ $p->title }}</div><div class="cuando">{{ \App\Models\Property::STATUSES[$p->status] ?? $p->status }} · ${{ number_format($p->price) }}</div></a>
        @endforeach
    @endif

    <div class="titulo">Dejar una nota</div>
    @include('partials._llamadas', ['para' => $client, 'movil' => true])
    <form method="POST" action="{{ route('movil.nota', ['cliente', $client->id]) }}" class="caja">@csrf
        <textarea name="texto" rows="3" placeholder="Toca aquí y luego el 🎤 del teclado para dictar"></textarea>
        <button class="btn azul" type="submit" style="margin:10px 0 0;">Guardar nota</button>
    </form>
    @if($notas->count())
        <div class="titulo">Lo último</div>
        <div class="caja" style="font-size:17px;">@foreach($notas as $n)<div style="padding:6px 0;border-bottom:1px solid #e2e8f0;">{{ \Illuminate\Support\Str::limit($n->description, 120) }} <span style="color:#94a3b8;">· {{ $n->created_at->locale('es')->diffForHumans() }}</span></div>@endforeach</div>
    @endif
@endsection
