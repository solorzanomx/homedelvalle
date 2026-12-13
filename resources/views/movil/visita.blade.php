@extends('movil._layout')
@section('titulo', 'Visita')
@section('atras', route('movil.citas'))
@section('contenido')
    {{-- La cita paso a paso (2026-12-04, docs/funcionalidades/seguimiento-movil.md): un paso según su estado --}}
    @php
        $cancelada = in_array($v->outcome, ['cancelada', 'cancelled'], true);
        $noLlego = $v->outcome === 'no_asistio';
        $antes = ! $cancelada && ! $v->completed_at && ! $noLlego && $v->scheduled_at->gt(now()->addHour());
        $puedeTerminar = ! $cancelada && ! $v->completed_at && ! $noLlego && $v->scheduled_at->lte(now()->addHour());
        $email = $v->contactEmail() && \App\Support\LeadResumen::correoReal($v->contactEmail()) ? $v->contactEmail() : null;
        $correoOk = $email && \App\Support\ModoPrueba::permitidoManual($email);
        $avisarFecha = ($c = $v->ultimoEnvio('cambio_fecha')) && (! ($n = $v->ultimoEnvio('nueva_fecha')) || $n['at']->lt($c['at']));
        $env = fn ($tipo) => $v->ultimoEnvio($tipo);
    @endphp
    <div class="caja">
        <div class="nom" style="font-size:18px;font-weight:700;">{{ \App\Support\SeguimientoMovil::nombre($v->contactName() ?? 'Visitante') }}</div>
        <div style="margin-top:4px;">{{ $v->property?->title ?? 'Visita' }}</div>
        <div style="margin-top:6px;font-weight:800;">📅 {{ ucfirst($v->scheduled_at->locale('es')->isoFormat('dddd D [de] MMMM [a las] h:mm a')) }}</div>
        <div style="color:{{ $cancelada ? '#b91c1c' : $estado[1] }};font-weight:800;margin-top:6px;">{{ $cancelada ? 'Cancelada' : $estado[0] }}</div>
        @if($v->property?->colony)<div style="color:#64748b;font-size:15px;margin-top:2px;">📍 {{ $v->property->colony }}</div>@endif
        <div style="font-size:15px;margin-top:4px;">@if($tel)📱 {{ $v->contactPhone() }}@endif @if($email) · ✉️ {{ $email }}@endif</div>
    </div>

    @if($cancelada)
        <div class="que">👉 Avísale que se canceló</div>
        @include('movil._envio', ['tipo' => 'cancelacion', 'texto' => 'Avisarle', 'conCorreo' => false])
        <a class="btn gris" href="{{ route('movil.visita.fecha', $v) }}">📅 Ponerle otra fecha</a>

    @elseif($v->reschedule_requested_at && ! $v->completed_at)
        <div class="pregunta"><h2>Pidió cambiar la fecha</h2>@if($v->reschedule_message)<div style="font-style:italic;margin-bottom:10px;">«{{ $v->reschedule_message }}»</div>@endif
            <a class="btn azul" href="{{ route('movil.visita.fecha', $v) }}">📅 Cambiar la fecha</a></div>

    @elseif($avisarFecha && ! $v->completed_at)
        <div class="que">👉 Avísale la nueva fecha</div>
        @include('movil._envio', ['tipo' => 'nueva_fecha', 'texto' => 'Mandar la nueva fecha'])

    @elseif($antes)
        @php
            $avisoEnviado = $env('aviso') ?? $env('confirmacion') ?? $env('nueva_fecha');
        @endphp
        @if($v->scheduled_at->isToday())
            {{-- El día de la cita: el recordatorio ES la confirmación (a los clientes se les olvida) --}}
            @if($v->confirmed_at)
                <div class="que" style="background:#f0fdf4;border-color:#bbf7d0;color:#14532d;">✓ Confirmó. ¡Nos vemos a las {{ $v->scheduled_at->format('g:i a') }}!</div>
            @else
                <div class="que">👉 Mándale el recordatorio para que confirme</div>
                @include('movil._envio', ['tipo' => 'recordatorio', 'texto' => $env('recordatorio') ? 'Volver a mandar el recordatorio' : 'Recordatorio para confirmar', 'conCorreo' => false, 'secundario' => (bool) $env('recordatorio')])
                <form method="POST" action="{{ route('movil.visita.confirmada', $v) }}">@csrf<button class="btn blanco" type="submit">✓ Ya me confirmó</button></form>
            @endif
        @elseif(! $avisoEnviado)
            <div class="que">👉 Mándale el aviso de la cita (con la liga para guardarla en su calendario)</div>
            @include('movil._envio', ['tipo' => 'aviso', 'texto' => 'Mandar el aviso'])
        @else
            <div class="que" style="background:#f0fdf4;border-color:#bbf7d0;color:#14532d;">✓ Ya tiene el aviso. El {{ $v->scheduled_at->locale('es')->isoFormat('dddd D') }} te toca mandarle el recordatorio para que confirme.</div>
            @include('movil._envio', ['tipo' => 'aviso', 'texto' => 'Volver a mandar el aviso', 'secundario' => true])
            @unless($v->confirmed_at)
                <form method="POST" action="{{ route('movil.visita.confirmada', $v) }}">@csrf<button class="btn blanco" type="submit">✓ Ya me confirmó</button></form>
            @endunless
        @endif

    @elseif($puedeTerminar)
        <div class="pregunta">
            <h2>¿Ya terminó la visita? ¿Cómo le fue?</h2>
            {{-- Lo que dijo en persona suele ser lo más honesto (2026-12-05): se puede dictar --}}
            <form method="POST" action="{{ route('movil.visita.termino', $v) }}">@csrf
                <textarea name="comentario_visita" rows="2" placeholder="¿Qué comentó? (opcional · toca el 🎤 del teclado para dictar)" style="margin-bottom:10px;">{{ old('comentario_visita', $v->comentario_visita) }}</textarea>
                @foreach(\App\Http\Controllers\MovilController::RESULTADOS_VISITA as $k => $txt)
                    <button class="btn {{ $k === 'interesado' ? 'azul' : ($k === 'no_asistio' ? 'rojo' : 'blanco') }}" type="submit" name="resultado" value="{{ $k }}">{{ $txt }}</button>
                @endforeach
            </form>
            @unless($v->confirmed_at)<div style="font-size:14px;color:#92400e;">Aún no confirmaba. Si todavía no llega: @include('movil._envio', ['tipo' => 'recordatorio', 'texto' => 'Escribirle', 'conCorreo' => false, 'chico' => true])</div>@endunless
        </div>

    @elseif($v->completed_at && ! $noLlego)
        {{-- Lo que comentó en la visita: se puede agregar o corregir después --}}
        <form method="POST" action="{{ route('movil.visita.comentario', $v) }}" class="caja">@csrf
            <div style="font-weight:700;margin-bottom:6px;">📝 Lo que comentó en la visita</div>
            <textarea name="comentario_visita" rows="2" placeholder="Ej. le gustó la luz, le pareció caro el mantenimiento… (toca el 🎤 para dictar)">{{ $v->comentario_visita }}</textarea>
            <button class="btn gris" type="submit" style="margin:8px 0 0;">Guardar</button>
        </form>
        @if($v->feedback_submitted_at)
            <div class="caja">⭐ Ya respondió: {{ ['liked' => '👍 le gustó', 'neutral' => '😐 regular', 'disliked' => '👎 no le gustó'][$v->visitor_reaction] ?? '' }}{{ $v->price_perception ? ' · precio ' . (['fair' => 'justo', 'negotiable' => 'negociable', 'high' => 'alto'][$v->price_perception] ?? '') : '' }}@if($v->visitor_comment)<div style="font-style:italic;margin-top:4px;">«{{ $v->visitor_comment }}»</div>@endif</div>
        @else
            @unless($env('cuestionario'))<div class="que">👉 Mándale el cuestionario: ¿qué le pareció? (3 preguntas)</div>@endunless
            @include('movil._envio', ['tipo' => 'cuestionario', 'texto' => $env('cuestionario') ? 'Volver a mandar el cuestionario' : 'Mandar el cuestionario', 'secundario' => (bool) $env('cuestionario')])
        @endif
        @if($convertible && in_array($v->outcome, ['visita_interesado', 'visita_otra', 'visita_pensando'], true))
            <form method="POST" action="{{ route('movil.visita.cliente', $v) }}">@csrf<button class="btn azul" type="submit">⭐ Sigue adelante: hacerlo cliente</button></form>
        @endif
        @if($v->outcome === 'visita_pensando')
            <div class="que">🤔 Lo está pensando: te dejé una tarea para escribirle en 3 días. Si quieres, hazlo ya:</div>
            @include('movil._envio', ['tipo' => 'seguimiento', 'texto' => 'Darle seguimiento', 'conCorreo' => false, 'secundario' => true])
        @endif
        @if(in_array($v->outcome, ['visita_interesado', 'visita_otra', 'visita_pensando'], true))
            @if($v->form_submission_id && ! $clienteId)<a class="btn gris" href="{{ route('movil.agendar', ['lead', $v->form_submission_id]) }}">📅 Agendar otra visita</a>
            @elseif($clienteId)<a class="btn gris" href="{{ route('movil.agendar', ['cliente', $clienteId]) }}">📅 Agendar otra visita</a>@endif
        @endif
    @endif

    @if($noLlego)
        {{-- No llegó (2026-12-13): sin reclamo, abrir la puerta a otra fecha; hay tarea para mañana --}}
        <div class="pregunta">
            <h2>✋ No llegó</h2>
            <div class="que">Escríbele sin reclamo para buscar otra fecha (también te dejé una tarea para mañana).</div>
            @include('movil._envio', ['tipo' => 'no_llego', 'texto' => 'Escribirle para reagendar', 'conCorreo' => false])
            @if($v->form_submission_id && ! $clienteId)<a class="btn gris" href="{{ route('movil.agendar', ['lead', $v->form_submission_id]) }}">📅 Agendar otra visita</a>
            @elseif($clienteId)<a class="btn gris" href="{{ route('movil.agendar', ['cliente', $clienteId]) }}">📅 Agendar otra visita</a>@endif
        </div>
    @endif
    @if($tel)<a class="btn blanco" href="tel:+52{{ $tel }}">📞 Llamar</a>@endif
    @if(! $cancelada && ! $v->completed_at && ! $noLlego)
        <div class="dos" style="margin-bottom:10px;">
            <a class="btn gris" href="{{ route('movil.visita.fecha', $v) }}" style="margin:0;">📅 Cambiar fecha</a>
            @if(\App\Support\VisitaCambios::borrable($v))
                {{-- Todavía no le llegó nada: "me equivoqué" la borra (no queda una cancelada que nunca existió) --}}
                <form method="POST" action="{{ route('movil.visita.borrar', $v) }}" onsubmit="return confirm('¿Borrar esta visita? Todavía no le mandaste nada.')">@csrf<button class="btn rojo" type="submit" style="margin:0;">🗑 Borrar</button></form>
            @else
                <form method="POST" action="{{ route('movil.visita.cancelar', $v) }}" onsubmit="return confirm('¿Cancelar esta visita?')">@csrf<button class="btn rojo" type="submit" style="margin:0;">✕ Cancelar</button></form>
            @endif
        </div>
    @endif
    @if($v->form_submission_id)<a class="btn gris" href="{{ route('movil.lead', $v->form_submission_id) }}">Ver a la persona</a>
    @elseif($v->client_id)<a class="btn gris" href="{{ route('movil.cliente', $v->client_id) }}">Ver a la persona</a>@endif
    @if($v->property)<a class="btn gris" href="{{ route('movil.inmueble', $v->property) }}">Ver el inmueble</a>@endif

    @if($envios = $v->enviosTexto())
        <div class="titulo">Lo que le has mandado</div>
        <div class="caja" style="font-size:15px;">@foreach(array_reverse($envios) as $e)<div style="padding:4px 0;border-bottom:1px solid #f1f5f9;">{{ $e }}</div>@endforeach</div>
    @endif
@endsection
