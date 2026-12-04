@extends('movil._layout')
@section('titulo', 'Visita')
@section('atras', route('movil.hoy'))
@section('contenido')
    @php $pasada = $v->scheduled_at->lt(now()); @endphp
    <div class="caja">
        <div class="nom" style="font-size:18px;font-weight:700;">{{ \App\Support\SeguimientoMovil::nombre($v->contactName()) }}</div>
        <div style="margin-top:4px;">{{ $v->property?->title ?? 'Visita' }}</div>
        <div style="margin-top:6px;font-weight:800;">📅 {{ ucfirst($v->scheduled_at->locale('es')->isoFormat('dddd D [de] MMMM [a las] h:mm a')) }}</div>
        <div style="color:{{ $estado[1] }};font-weight:800;margin-top:6px;">{{ $estado[0] }}</div>
        @if($v->property?->colony)<div style="color:#64748b;font-size:15px;margin-top:2px;">📍 {{ $v->property->colony }}</div>@endif
    </div>

    @php($puedeTerminar = ! $v->completed_at && $v->outcome !== 'no_asistio' && $v->scheduled_at->lte(now()->addHour()))
    @if($puedeTerminar)
        {{-- Terminó la visita (2026-12-04): cómo le fue → cuestionario → ¿sigue? --}}
        <div class="pregunta">
            <h2>¿Ya terminó la visita? ¿Cómo le fue?</h2>
            @foreach(\App\Http\Controllers\MovilController::RESULTADOS_VISITA as $k => $txt)
                <form method="POST" action="{{ route('movil.visita.termino', $v) }}">@csrf<input type="hidden" name="resultado" value="{{ $k }}">
                    <button class="btn {{ $k === 'interesado' ? 'azul' : ($k === 'no_asistio' ? 'rojo' : 'blanco') }}" type="submit">{{ $txt }}</button></form>
            @endforeach
        </div>
    @elseif($v->completed_at && $v->outcome !== 'no_asistio')
        @unless($v->feedback_submitted_at)
            @if(! $v->feedback_requested_at)<div class="que">👉 Mándale el cuestionario (3 preguntas)</div>@endif
            @if($v->contactPhone())<a class="btn {{ $v->feedback_requested_at ? 'blanco' : 'verde' }}" href="{{ route('movil.visita.cuestionario', $v) }}">💬 {{ $v->feedback_requested_at ? 'Volver a mandar' : 'Mandar' }} el cuestionario por WhatsApp</a>@endif
        @else
            <div class="caja">⭐ Ya respondió: {{ ['liked' => '👍 le gustó', 'neutral' => '😐 regular', 'disliked' => '👎 no le gustó'][$v->visitor_reaction] ?? '' }}{{ $v->price_perception ? ' · precio ' . (['fair' => 'justo', 'negotiable' => 'negociable', 'high' => 'alto'][$v->price_perception] ?? '') : '' }}@if($v->visitor_comment)<div style="font-style:italic;margin-top:4px;">«{{ $v->visitor_comment }}»</div>@endif</div>
        @endunless
        @if($convertible && in_array($v->outcome, ['visita_interesado', 'visita_otra'], true))
            <form method="POST" action="{{ route('movil.visita.cliente', $v) }}">@csrf<button class="btn azul" type="submit">⭐ Sigue adelante: hacerlo cliente</button></form>
        @endif
        @if($v->outcome === 'visita_otra' || $v->outcome === 'visita_interesado')
            @if($v->form_submission_id && ! $clienteId)<a class="btn gris" href="{{ route('movil.agendar', ['lead', $v->form_submission_id]) }}">📅 Agendar otra visita</a>
            @elseif($clienteId)<a class="btn gris" href="{{ route('movil.agendar', ['cliente', $clienteId]) }}">📅 Agendar otra visita</a>@endif
        @endif
    @endif

    @if(! $pasada)
        <div class="que">👉 Confírmale la visita</div>
        @if($wa = $v->whatsappConfirmationUrl())<a class="btn verde" href="{{ $wa }}">💬 Mandar confirmación por WhatsApp</a>@endif
        @unless($v->confirmed_at)
            <form method="POST" action="{{ route('movil.visita.confirmada', $v) }}">@csrf<button class="btn azul" type="submit">✓ Ya me confirmó</button></form>
        @endunless
    @endif
    @if($tel)<a class="btn blanco" href="tel:+52{{ $tel }}">📞 Llamar</a>@endif
    @if($v->form_submission_id)<a class="btn gris" href="{{ route('movil.lead', $v->form_submission_id) }}">Ver a la persona</a>
    @elseif($v->client_id)<a class="btn gris" href="{{ route('movil.cliente', $v->client_id) }}">Ver a la persona</a>@endif
    @if($v->property)<a class="btn gris" href="{{ route('movil.inmueble', $v->property) }}">Ver el inmueble</a>@endif
@endsection
