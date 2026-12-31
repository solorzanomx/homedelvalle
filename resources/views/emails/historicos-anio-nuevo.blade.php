{{-- Feliz 2027 a la base vieja de EasyBroker (FelicitacionHistoricos, docs/funcionalidades/contactos-historicos.md).
     Mismo formato que la felicitación de Navidad: franja de imagen con la marca (public/img/correo/anio-nuevo-2027.jpg,
     64 KB) y el mensaje SIEMPRE en texto (lista vieja: un correo que es solo imagen lo castigan los filtros y muchos no
     muestran imágenes). Corto, sin vender ni botones; un renglón según quién es. Contestar = vigente. --}}
<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Feliz 2027</title></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">Hace tiempo coincidimos y queríamos desearte un buen año.</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:24px 0;">
<tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;">
    <tr><td style="background:#0d1d35;line-height:0;font-size:0;">
        <img src="{{ $imagen }}" width="600" alt="Feliz 2027 de parte de Home del Valle" style="display:block;width:100%;max-width:600px;height:auto;border:0;color:#ffffff;font-size:22px;line-height:1.4;">
    </td></tr>
    <tr><td style="padding:30px 32px 26px;font-size:16px;line-height:1.65;">
        <p style="margin:0 0 16px;">Hola{{ $nombre ? ', ' . $nombre : '' }}:</p>
        <p style="margin:0 0 16px;">Hace tiempo estuvimos en contacto contigo desde Home del Valle, en Benito Juárez, y no queríamos dejar pasar el inicio de año sin saludarte.</p>
        <p style="margin:0 0 16px;">Te deseamos un 2027 con salud, tranquilidad y buenos proyectos.</p>
        @if($renglon)<p style="margin:0 0 16px;padding:12px 16px;background:#f8fafc;border-left:3px solid #2563eb;border-radius:4px;">{{ $renglon }}</p>@endif
        <p style="margin:0 0 22px;">Si quieres, contesta este correo y platicamos.</p>
        <p style="margin:0;">Un abrazo,</p>
        <p style="margin:4px 0 0;font-weight:bold;color:#0d1d35;">El equipo de Home del Valle</p>
        <p style="margin:2px 0 0;font-size:14px;color:#64748b;">Pocos inmuebles. Más control. Mejores resultados.</p>
        <p style="margin:2px 0 0;font-size:14px;"><a href="https://homedelvalle.mx" style="color:#2563eb;text-decoration:none;">homedelvalle.mx</a></p>
    </td></tr>
</table>
@if($baja)
<p style="max-width:600px;margin:14px auto 0;padding:0 16px;font-size:12px;line-height:1.5;color:#94a3b8;text-align:center;">Te escribimos porque estuviste en contacto con Home del Valle. Si este correo ya no es tuyo o prefieres no recibir más, <a href="{{ $baja }}" style="color:#94a3b8;">date de baja aquí</a>.</p>
@endif
</td></tr></table>
</body></html>
