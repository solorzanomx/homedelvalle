{{-- Mandar algo de la visita: WhatsApp (siempre) + correo (si tiene y aplica). Abajo, cuándo y por dónde se mandó la última vez. --}}
@php
    $conCorreo = $conCorreo ?? true;
    $ult = $v->ultimoEnvio($tipo);
@endphp
@if(! empty($chico))
    <form method="POST" action="{{ route('movil.visita.enviar', $v) }}" style="display:inline;">@csrf<input type="hidden" name="tipo" value="{{ $tipo }}"><input type="hidden" name="via" value="whatsapp"><button type="submit" style="background:none;border:0;color:#15803d;font-weight:800;font-size:14px;padding:0;">💬 {{ $texto }}</button></form>
@else
    @if($tel)
        <form method="POST" action="{{ route('movil.visita.enviar', $v) }}">@csrf<input type="hidden" name="tipo" value="{{ $tipo }}"><input type="hidden" name="via" value="whatsapp">
            <button class="btn {{ ! empty($secundario) ? 'blanco' : 'verde' }}" type="submit">💬 {{ $texto }} por WhatsApp</button></form>
    @endif
    @if($conCorreo && $email)
        @if($correoOk)
            <form method="POST" action="{{ route('movil.visita.enviar', $v) }}">@csrf<input type="hidden" name="tipo" value="{{ $tipo }}"><input type="hidden" name="via" value="email">
                <button class="btn blanco" type="submit">✉️ {{ $texto }} por correo</button></form>
        @else
            <div style="font-size:13px;color:#92400e;margin:-4px 2px 10px;">✉️ Por correo: detenido mientras el sistema está en modo prueba.</div>
        @endif
    @endif
    @if($ult)<div style="font-size:13px;color:#15803d;margin:-4px 2px 10px;">✓ Enviado por {{ $ult['via'] === 'email' ? 'correo' : 'WhatsApp' }} {{ $ult['at']->locale('es')->isToday() ? 'hoy ' . $ult['at']->format('g:i a') : $ult['at']->locale('es')->isoFormat('D MMM h:mm a') }}</div>@endif
@endif
