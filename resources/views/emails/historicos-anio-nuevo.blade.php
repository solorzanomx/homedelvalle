{{-- Feliz 2027 a la base vieja de EasyBroker (FelicitacionHistoricos, docs/funcionalidades/contactos-historicos.md).
     Corto, de persona a persona, sin imagen ni botones (mejor entrega); un renglón según quién es. Contestar = vigente. --}}
<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Feliz 2027</title></head>
<body style="margin:0;padding:0;background:#ffffff;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">Hace tiempo coincidimos y queríamos desearte un buen año.</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td style="padding:24px 16px;">
<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;font-size:16px;line-height:1.6;">
    <tr><td>
        <p style="margin:0 0 14px;">Hola{{ $nombre ? ', ' . $nombre : '' }}:</p>
        <p style="margin:0 0 14px;">Hace tiempo estuvimos en contacto contigo desde Home del Valle, en Benito Juárez, y no queríamos dejar pasar el inicio de año sin saludarte.</p>
        <p style="margin:0 0 14px;">Te deseamos un 2027 con salud, tranquilidad y buenos proyectos.</p>
        @if($renglon)<p style="margin:0 0 14px;">{{ $renglon }}</p>@endif
        <p style="margin:0 0 18px;">Si quieres, contesta este correo y platicamos.</p>
        <p style="margin:0;">Un abrazo,</p>
        <p style="margin:4px 0 0;font-weight:bold;color:#0d1d35;">Home del Valle Bienes Raíces</p>
        <p style="margin:2px 0 0;font-size:14px;"><a href="https://homedelvalle.mx" style="color:#2563eb;text-decoration:none;">homedelvalle.mx</a></p>
    </td></tr>
</table>
@if($baja)
<p style="max-width:560px;margin:22px 0 0;font-size:12px;line-height:1.5;color:#94a3b8;">Te escribimos porque estuviste en contacto con Home del Valle. Si este correo ya no es tuyo o prefieres no recibir más, <a href="{{ $baja }}" style="color:#94a3b8;">date de baja aquí</a>.</p>
@endif
</td></tr></table>
</body></html>
