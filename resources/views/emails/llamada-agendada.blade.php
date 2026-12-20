@php
    $L = \App\Support\Llamadas::class;
    $video = $i->modalidad === 'video';
    $nombre = $i->client?->name ?? ($i->formSubmission ? \App\Support\LeadSituacion::nombreReal($i->formSubmission) : null);
    $asesorPila = \App\Support\EstiloMensajes::pila($asesor?->full_name ?: $asesor?->name);
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $video ? 'Videollamada' : 'Llamada' }} — Home del Valle</title>
</head>
<body style="margin:0;padding:0;background:#F1F4F8;font-family:-apple-system,'Segoe UI',Arial,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#F1F4F8;">
<tr><td align="center" style="padding:40px 16px;">
<table role="presentation" width="560" cellpadding="0" cellspacing="0" border="0" style="width:560px;max-width:560px;background:#FFFFFF;border:1px solid #E6EAF1;border-radius:20px;overflow:hidden;">
    <tr><td style="background:#0E304B;padding:22px 34px;">
        <div style="font-size:11px;color:#8FA9D2;font-weight:700;letter-spacing:.5px;">HOME DEL VALLE</div>
    </td></tr>
    <tr><td style="padding:30px 34px 10px;">
        <p style="font-size:15px;line-height:1.7;color:#334155;margin:0 0 14px;">{{ \App\Support\EstiloMensajes::saludo($nombre) }} {{ \App\Support\EstiloMensajes::presentacion($asesorPila) }}</p>
        <p style="font-size:15px;line-height:1.7;color:#334155;margin:0 0 18px;">Te confirmo nuestra {{ $video ? 'videollamada' : 'llamada' }}:</p>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#EFF6FF;border-radius:14px;">
            <tr><td style="padding:18px 20px;">
                <div style="font-size:17px;font-weight:800;color:#0E304B;">{{ ucfirst($i->scheduled_at->locale('es')->isoFormat('dddd D [de] MMMM')) }}</div>
                <div style="font-size:15px;color:#1d4ed8;font-weight:700;margin-top:2px;">{{ $i->scheduled_at->format('g:i') }} {{ $i->scheduled_at->hour < 12 ? 'am' : 'pm' }} · {{ $i->duracion_min ?: 30 }} minutos</div>
                <div style="font-size:14px;color:#475569;margin-top:6px;">{{ $video ? 'Por videollamada' : 'Te llamo a tu teléfono' . ($asesor?->phone ? ' desde el ' . $asesor->phone : '') }}</div>
            </td></tr>
        </table>
        @if($video && $i->meeting_url)
            <p style="margin:20px 0 6px;"><a href="{{ $i->meeting_url }}" style="display:inline-block;background:#2563eb;color:#fff;text-decoration:none;font-weight:700;padding:12px 22px;border-radius:10px;">Entrar a la videollamada</a></p>
            <p style="font-size:12.5px;color:#64748b;margin:0 0 6px;">Funciona desde el celular o la computadora; no necesitas instalar nada.</p>
        @elseif($video)
            <p style="font-size:14px;color:#475569;margin:18px 0 6px;">Un rato antes te mando la liga para entrar.</p>
        @endif
        <p style="font-size:14px;line-height:1.7;color:#475569;margin:18px 0 6px;">Va adjunto el evento para que lo agregues a tu calendario con un toque. Si necesitas otro horario, contéstame este correo.</p>
    </td></tr>
    <tr><td style="padding:10px 34px 28px;font-size:12px;color:#94a3b8;">Home del Valle · homedelvalle.mx</td></tr>
</table>
</td></tr>
</table>
</body>
</html>
