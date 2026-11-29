{{-- Invitación a la cartera con permiso (docs/funcionalidades/cartera-con-permiso.md). --}}
<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:24px 0;">
<tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;">
    <tr><td style="background:#1e1b4b;padding:18px 28px;color:#ffffff;font-size:15px;font-weight:bold;letter-spacing:.5px;">HOME DEL VALLE</td></tr>
    <tr><td style="padding:28px;font-size:15px;line-height:1.6;">
        <p style="margin:0 0 14px;">Hola{{ $nombre ? ' ' . $nombre : '' }}:</p>
        <p style="margin:0 0 14px;">Gracias por escribirnos. Muchas de las mejores opciones en Benito Juárez se van antes de publicarse en los portales.</p>
        <p style="margin:0 0 22px;">¿Quieres que te avisemos cuando tengamos algo que encaje con lo que buscas? Te toma 30 segundos decirnos qué buscas y por dónde prefieres que te avisemos.</p>
        <p style="margin:0 0 22px;text-align:center;">
            <a href="{{ $liga }}" style="display:inline-block;background:#2563eb;color:#ffffff;text-decoration:none;font-weight:bold;font-size:15px;padding:12px 28px;border-radius:8px;">Sí, avísame</a>
        </p>
        <p style="margin:0;font-size:13px;color:#64748b;">Si ya no estás buscando, en la misma página puedes decirnos "No, gracias" y no te volveremos a escribir.</p>
        @if($asesor)<p style="margin:18px 0 0;font-weight:bold;">{{ $asesor }}<br><span style="font-weight:normal;color:#64748b;">Home del Valle</span></p>@endif
    </td></tr>
</table>
</td></tr></table>
</body></html>
