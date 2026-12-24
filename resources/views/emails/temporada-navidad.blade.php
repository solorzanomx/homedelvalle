{{-- Felicitación de Navidad 2026 (FelicitacionTemporada, docs/funcionalidades/felicitacion-temporada.md): a todas las
     personas del CRM y al equipo. Sin vender, sin botones; solo la liga al sitio y la baja (fuera del equipo). --}}
<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Feliz Navidad</title></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
<div style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ $preencabezado }}</div>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:24px 0;">
<tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;">
    <tr><td style="background:#0d1d35;line-height:0;font-size:0;">
        <img src="{{ $imagen }}" width="600" alt="{{ $alt }}" style="display:block;width:100%;max-width:600px;height:auto;border:0;color:#ffffff;font-size:22px;line-height:1.4;">
    </td></tr>
    <tr><td style="padding:30px 32px 26px;font-size:16px;line-height:1.65;">
        <p style="margin:0 0 16px;">Hola{{ $nombre ? ', ' . $nombre : '' }}:</p>
        <p style="margin:0 0 16px;">En esta época del año queremos hacer una pausa para agradecerte por coincidir con nosotros y por la confianza que nos diste, ya sea en una plática, una visita o un proyecto que hicimos juntos.</p>
        <p style="margin:0 0 16px;">En Home del Valle creemos que un hogar es mucho más que una propiedad: es el lugar donde compartimos momentos, construimos recuerdos y damos forma a nuevos comienzos.</p>
        <p style="margin:0 0 16px;">Te deseamos a ti y a los tuyos unas fiestas llenas de alegría, tranquilidad y buenos momentos, y que 2027 llegue con salud, nuevas oportunidades y muchos motivos para celebrar.</p>
        <p style="margin:0 0 22px;font-weight:bold;color:#0d1d35;font-size:18px;">¡Feliz Navidad!</p>
        <p style="margin:0;">Con aprecio,</p>
        <p style="margin:4px 0 0;font-weight:bold;color:#0d1d35;">El equipo de Home del Valle</p>
        <p style="margin:2px 0 0;font-size:14px;color:#64748b;">Pocos inmuebles. Más control. Mejores resultados.</p>
        <p style="margin:2px 0 0;font-size:14px;"><a href="https://homedelvalle.mx" style="color:#2563eb;text-decoration:none;">homedelvalle.mx</a></p>
    </td></tr>
</table>
@if($baja)
<p style="max-width:600px;margin:14px auto 0;padding:0 16px;font-size:12px;line-height:1.5;color:#94a3b8;text-align:center;">Recibes este correo porque has estado en contacto con Home del Valle. ¿Prefieres no recibir más correos? <a href="{{ $baja }}" style="color:#94a3b8;">Darme de baja</a></p>
@endif
</td></tr></table>
</body></html>
