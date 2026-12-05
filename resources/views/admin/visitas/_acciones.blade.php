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
<div style="display:flex;gap:.4rem;flex-wrap:wrap;align-items:center;margin-top:.5rem;">
    @if($vCancelada)<span class="badge" style="background:#fee2e2;color:#991b1b;">✕ Cancelada</span>@endif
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
    @if($vTel && $vAvisoCambio && ! $vCancelada)
        <form method="POST" action="{{ route('movil.visita.enviar', $visit) }}" target="_blank">@csrf<input type="hidden" name="tipo" value="nueva_fecha"><input type="hidden" name="via" value="whatsapp">
            <button type="submit" class="btn btn-outline" style="font-size:.78rem;border-color:#bbf7d0;color:#166534;">💬 Avisarle la nueva fecha</button></form>
    @endif
    @if($vTel && $vAvisoCancel)
        <form method="POST" action="{{ route('movil.visita.enviar', $visit) }}" target="_blank">@csrf<input type="hidden" name="tipo" value="cancelacion"><input type="hidden" name="via" value="whatsapp">
            <button type="submit" class="btn btn-outline" style="font-size:.78rem;border-color:#bbf7d0;color:#166534;">💬 Avisarle que se canceló</button></form>
    @endif
</div>
@if($vEnvios = $visit->enviosTexto())
    <div style="margin-top:.35rem;font-size:.75rem;color:var(--text-muted);">📨 {{ implode(' · ', $vEnvios) }}</div>
@endif
