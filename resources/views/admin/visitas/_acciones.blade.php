{{--
  Acciones de una visita en el CRM (2026-12-04, docs/funcionalidades/agendar-visitas.md): Cambiar fecha, Cancelar,
  Borrar (si no se le mandó nada), avisar la nueva fecha / la cancelación por WhatsApp, y el historial de envíos.
  Misma regla que la app del celular (App\Support\VisitaCambios). Los envíos reutilizan la ruta de la app.
--}}
@php
    $vCancelada = in_array($visit->outcome, ['cancelada', 'cancelled'], true);
    $vAbierta = ! $visit->completed_at && ! $visit->feedback_submitted_at && $visit->outcome !== 'no_asistio';
    $vCambio = $visit->ultimoEnvio('cambio_fecha');
    $vAvisoCambio = $vCambio && (! ($n = $visit->ultimoEnvio('nueva_fecha')) || $n['at']->lt($vCambio['at']));
    $vAvisoCancel = $vCancelada && ! $visit->ultimoEnvio('cancelacion');
    $vTel = $visit->contactPhone() && strlen(preg_replace('/\D/', '', $visit->contactPhone())) >= 10;
@endphp
@if($vAbierta && ! $vCancelada && $visit->scheduled_at?->lte(now()->addHour()))
    {{-- Ya pasó (o está por empezar) y nadie la cerró: cerrar aquí, igual que en la app --}}
    <div style="display:flex;gap:.35rem;flex-wrap:wrap;align-items:center;margin-top:.5rem;padding:.45rem .6rem;background:#fffbeb;border:1px solid #fde68a;border-radius:8px;">
        <strong style="font-size:.78rem;color:#92400e;">¿Cómo le fue?</strong>
        @foreach(\App\Http\Controllers\MovilController::RESULTADOS_VISITA as $k => $txt)
            <form method="POST" action="{{ route('movil.visita.termino', $visit) }}">@csrf<input type="hidden" name="resultado" value="{{ $k }}"><input type="hidden" name="volver" value="1">
                <button type="submit" class="btn btn-outline" style="font-size:.75rem;">{{ $txt }}</button></form>
        @endforeach
    </div>
@endif
{{-- Confirmó respondiendo el WhatsApp (2026-12-13): un toque, queda en el historial --}}
@if($vAbierta && ! $vCancelada && ! $visit->confirmed_at && $visit->scheduled_at?->gt(now()))
    <form method="POST" action="{{ route('movil.visita.confirmada', $visit) }}" style="margin-top:.5rem;">@csrf<input type="hidden" name="volver" value="1">
        <button type="submit" class="btn btn-outline" style="font-size:.75rem;color:#15803d;border-color:#86efac;">✓ Me confirmó (respondió)</button>
        <span style="font-size:.72rem;color:var(--text-muted);"> Sin confirmar todavía. El recordatorio le pide responder «SÍ».</span>
    </form>
@endif
@if($visit->outcome === 'no_asistio' && $vTel)
    <form method="POST" action="{{ route('movil.visita.enviar', $visit) }}" style="margin-top:.5rem;" target="_blank">@csrf<input type="hidden" name="tipo" value="no_llego"><input type="hidden" name="via" value="whatsapp">
        <button type="submit" class="btn btn-outline" style="font-size:.75rem;color:#15803d;">💬 Escribirle para reagendar</button></form>
@endif
@if($visit->outcome === 'visita_pensando' && $vTel)
    <form method="POST" action="{{ route('movil.visita.enviar', $visit) }}" style="margin-top:.5rem;" target="_blank">@csrf<input type="hidden" name="tipo" value="seguimiento"><input type="hidden" name="via" value="whatsapp">
        <button type="submit" class="btn btn-outline" style="font-size:.75rem;color:#15803d;">💬 Darle seguimiento (lo está pensando)</button></form>
@endif
<div style="display:flex;gap:.4rem;flex-wrap:wrap;align-items:center;margin-top:.5rem;">
    @if($vCancelada)<span class="badge" style="background:#fee2e2;color:#991b1b;">✕ Cancelada</span>@endif
    @if($visit->completed_at && $visit->outcome !== 'no_asistio')<span class="badge" style="background:#dcfce7;color:#166534;">✓ Terminó{{ isset(\App\Http\Controllers\MovilController::RESULTADOS_VISITA[str_replace('visita_', '', (string) $visit->outcome)]) ? ' · ' . \App\Http\Controllers\MovilController::RESULTADOS_VISITA[str_replace('visita_', '', (string) $visit->outcome)] : '' }}</span>@endif
    @if($visit->outcome === 'no_asistio')<span class="badge" style="background:#fee2e2;color:#991b1b;">✋ No llegó</span>@endif
    @if($vAbierta)
        <details style="display:inline-block;">
            <summary class="btn btn-outline" style="font-size:.78rem;list-style:none;cursor:pointer;">📅 {{ $vCancelada ? 'Ponerle otra fecha' : 'Cambiar fecha' }}</summary>
            <form method="POST" action="{{ route('visitas.fecha', $visit) }}" style="display:flex;gap:.4rem;align-items:center;margin-top:.4rem;flex-wrap:wrap;">@csrf
                <input type="date" name="fecha" required min="{{ now()->toDateString() }}" value="{{ $visit->scheduled_at?->isFuture() ? $visit->scheduled_at->toDateString() : '' }}" style="font-size:.8rem;">
                <input type="time" name="hora" required value="{{ $visit->scheduled_at?->format('H:i') }}" style="font-size:.8rem;">
                <button type="submit" class="btn btn-primary" style="font-size:.78rem;">Guardar</button>
            </form>
        </details>
        @if(\App\Support\VisitaCambios::borrable($visit))
            <form method="POST" action="{{ route('visitas.borrar', $visit) }}" onsubmit="return confirm('¿Borrar esta visita? Todavía no se le mandó nada.')">@csrf
                <button type="submit" class="btn btn-outline" style="font-size:.78rem;color:#b91c1c;border-color:#fecaca;" title="Me equivoqué al agendar">🗑 Borrar</button></form>
        @elseif(! $vCancelada)
            <form method="POST" action="{{ route('visitas.cancelar', $visit) }}" onsubmit="return confirm('¿Cancelar esta visita?')">@csrf
                <button type="submit" class="btn btn-outline" style="font-size:.78rem;color:#b91c1c;border-color:#fecaca;">✕ Cancelar</button></form>
        @endif
    @endif
    @if($vTel && $vAbierta && ! $vCancelada && $visit->scheduled_at?->isFuture() && ! $vAvisoCambio)
        @php
            // El día de la cita (sin confirmar): recordatorio para confirmar; antes: el aviso de la cita (2026-12-04)
            $vTipo = $visit->scheduled_at->isToday() && ! $visit->confirmed_at ? 'recordatorio' : 'aviso';
            $vYa = $visit->ultimoEnvio($vTipo) ?? ($vTipo === 'aviso' ? $visit->ultimoEnvio('confirmacion') : null);
        @endphp
        <form method="POST" action="{{ route('movil.visita.enviar', $visit) }}" target="_blank">@csrf<input type="hidden" name="tipo" value="{{ $vTipo }}"><input type="hidden" name="via" value="whatsapp">
            <button type="submit" class="btn btn-outline" style="font-size:.78rem;border-color:#bbf7d0;color:#166534;">💬 {{ $vYa ? 'Volver a mandar' : 'Mandar' }} {{ $vTipo === 'recordatorio' ? 'recordatorio para confirmar' : 'aviso de la cita' }} por WhatsApp</button></form>
    @endif
    @if($vTel && $vAvisoCambio && ! $vCancelada)
        <form method="POST" action="{{ route('movil.visita.enviar', $visit) }}" target="_blank">@csrf<input type="hidden" name="tipo" value="nueva_fecha"><input type="hidden" name="via" value="whatsapp">
            <button type="submit" class="btn btn-outline" style="font-size:.78rem;border-color:#bbf7d0;color:#166534;">💬 Avisarle la nueva fecha</button></form>
    @endif
    @if($vTel && $vAvisoCancel)
        <form method="POST" action="{{ route('movil.visita.enviar', $visit) }}" target="_blank">@csrf<input type="hidden" name="tipo" value="cancelacion"><input type="hidden" name="via" value="whatsapp">
            <button type="submit" class="btn btn-outline" style="font-size:.78rem;border-color:#bbf7d0;color:#166534;">💬 Avisarle que se canceló</button></form>
    @endif
</div>
@if($vAbierta && ! $vCancelada && $visit->scheduled_at?->isFuture() && ! $vTel)
    <div style="margin-top:.35rem;font-size:.75rem;color:#92400e;">📵 No dejó teléfono: no se le puede mandar por WhatsApp. Solo por correo{{ ! \App\Support\ModoPrueba::permitidoManual(null) ? ' (detenido mientras esté el modo prueba)' : '' }}.</div>
@endif
@if($vAbierta && ! $vCancelada && $visit->scheduled_at && ($visit->scheduled_at->hour < 7 || $visit->scheduled_at->hour >= 21))
    <div style="margin-top:.35rem;font-size:.75rem;color:#b91c1c;">⚠ La hora es {{ $visit->scheduled_at->format('g:i a') }} (de noche o madrugada). ¿Es correcta? Si no, usa Cambiar fecha.</div>
@endif
@if($vEnvios = $visit->enviosTexto())
    <div style="margin-top:.35rem;font-size:.75rem;color:var(--text-muted);">📨 {{ implode(' · ', $vEnvios) }}</div>
@endif
