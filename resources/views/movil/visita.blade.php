@extends('movil._layout')
@section('titulo', 'Visita')
@section('atras', route('movil.hoy'))
@section('contenido')
    @php $pasada = $v->scheduled_at->lt(now()); @endphp
    <div class="caja">
        <div class="nom" style="font-size:22px;font-weight:800;">{{ \App\Support\SeguimientoMovil::nombre($v->contactName()) }}</div>
        <div style="margin-top:4px;">{{ $v->property?->title ?? 'Visita' }}</div>
        <div style="margin-top:6px;font-weight:800;">📅 {{ ucfirst($v->scheduled_at->locale('es')->isoFormat('dddd D [de] MMMM [a las] h:mm a')) }}</div>
        @if($v->confirmed_at)<div style="color:#15803d;font-weight:800;margin-top:6px;">✓ Confirmada</div>@endif
    </div>
    @if(! $pasada)
        <div class="que">👉 Confírmale la visita</div>
        @if($wa = $v->whatsappConfirmationUrl())<a class="btn verde" href="{{ $wa }}">💬 Mandar confirmación por WhatsApp</a>@endif
        @unless($v->confirmed_at)
            <form method="POST" action="{{ route('movil.visita.confirmada', $v) }}">@csrf<button class="btn azul" type="submit">✓ Ya me confirmó</button></form>
        @endunless
    @else
        <div class="que">👉 Pregúntale qué le pareció</div>
        @if($wa = $v->whatsappFeedbackUrl())<a class="btn verde" href="{{ $wa }}">💬 Mandar las 3 preguntas por WhatsApp</a>@endif
    @endif
    @if($tel)<a class="btn blanco" href="tel:+52{{ $tel }}">📞 Llamar</a>@endif
    @if($v->form_submission_id)<a class="btn gris" href="{{ route('movil.lead', $v->form_submission_id) }}">Ver a la persona</a>
    @elseif($v->client_id)<a class="btn gris" href="{{ route('movil.cliente', $v->client_id) }}">Ver a la persona</a>@endif
@endsection
