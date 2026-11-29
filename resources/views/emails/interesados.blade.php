{{-- Correo de "Enviar a interesados" (docs/funcionalidades/enviar-a-interesados.md). Sin número exterior. --}}
<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:24px 0;">
<tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;">
    <tr><td style="background:#1e1b4b;padding:18px 28px;color:#ffffff;font-size:15px;font-weight:bold;letter-spacing:.5px;">HOME DEL VALLE</td></tr>
    <tr><td style="padding:28px 28px 8px;font-size:15px;line-height:1.6;">
        <p style="margin:0 0 14px;">Hola{{ $nombre ? ' ' . $nombre : '' }}:</p>
        @if($intro)<p style="margin:0 0 18px;">{!! nl2br(e($intro)) !!}</p>@endif
    </td></tr>
    <tr><td style="padding:0 28px;">
        <a href="{{ $liga }}" style="text-decoration:none;color:inherit;display:block;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;">
            @if($foto)<img src="{{ $foto }}" alt="" width="544" style="display:block;width:100%;max-height:320px;object-fit:cover;border:0;">@endif
            <div style="padding:16px 18px;">
                <div style="font-size:22px;font-weight:bold;color:#1e1b4b;">{{ $precio }}</div>
                <div style="font-size:15px;margin-top:4px;color:#1e293b;">{{ $titulo }}</div>
                @if($zona)<div style="font-size:13px;margin-top:4px;color:#64748b;">{{ $zona }}</div>@endif
                <div style="font-size:13px;margin-top:10px;color:#475569;">
                    @php($datos = array_filter([
                        $p->bedrooms ? $p->bedrooms . ' rec.' : null,
                        $p->bathrooms ? $p->bathrooms . ' baños' : null,
                        ($p->construction_area ?: $p->area) ? number_format((float) ($p->construction_area ?: $p->area)) . ' m²' : null,
                        $p->parking ? $p->parking . ' estac.' : null,
                    ]))
                    {{ implode(' · ', $datos) }}
                </div>
            </div>
        </a>
    </td></tr>
    <tr><td align="center" style="padding:22px 28px 6px;">
        <a href="{{ $liga }}" style="display:inline-block;background:#2563eb;color:#ffffff;text-decoration:none;font-weight:bold;font-size:15px;padding:12px 28px;border-radius:8px;">Ver fotos y detalles</a>
    </td></tr>
    <tr><td style="padding:18px 28px 26px;font-size:14px;line-height:1.6;">
        <p style="margin:0;">Si te interesa verlo en persona, responde este correo{{ $asesor_tel ? ' o escríbeme al ' . $asesor_tel : '' }} y lo agendamos.</p>
        @if($asesor)<p style="margin:14px 0 0;font-weight:bold;">{{ $asesor }}<br><span style="font-weight:normal;color:#64748b;">Home del Valle</span></p>@endif
    </td></tr>
    <tr><td style="background:#f8fafc;border-top:1px solid #e2e8f0;padding:14px 28px;font-size:11px;line-height:1.5;color:#94a3b8;">
        Recibes este correo porque nos contactaste buscando un inmueble. Ubicación aproximada; la dirección exacta se comparte al agendar la visita.
        Si ya no quieres recibir opciones, <a href="{{ $baja }}" style="color:#64748b;">date de baja aquí</a>.
    </td></tr>
</table>
</td></tr></table>
</body></html>
