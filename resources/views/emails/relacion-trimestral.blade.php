{{-- Boletín trimestral de relación (RelacionLargoPlazo, 2026-12-16): mercado de su zona con datos publicados del Observatorio,
     un artículo y dos accesos suaves. Sin vender, sin WhatsApp, con baja. Nunca nombrar los portales fuente. --}}
<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:24px 0;">
<tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;">
    <tr><td style="background:#0d1d35;border-bottom:3px solid #2563eb;padding:18px 28px;color:#ffffff;font-size:15px;font-weight:bold;letter-spacing:.5px;">HOME DEL VALLE <span style="font-weight:normal;color:#93c5fd;font-size:13px;">· Mercado {{ $trimestre }}</span></td></tr>
    <tr><td style="padding:28px;font-size:15px;line-height:1.6;">
        <p style="margin:0 0 14px;">Hola{{ $nombre ? ' ' . $nombre : '' }}:</p>
        <p style="margin:0 0 18px;">Cada trimestre te compartimos cómo va el mercado inmobiliario en Benito Juárez, con lo que medimos en nuestro Observatorio de precios. Por si te sirve hoy o más adelante.</p>

        @if($mercado['filas'])
        <p style="margin:0 0 8px;font-weight:bold;color:#0d1d35;">Precio por m² de departamentos en venta</p>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e2e8f0;border-radius:10px;margin:0 0 8px;font-size:14px;">
            @foreach(array_slice($mercado['filas'], 0, 6) as $f)
            <tr style="{{ $f['suya'] ? 'background:#eff6ff;' : '' }}">
                <td style="padding:9px 14px;border-bottom:1px solid #f1f5f9;">{{ $f['zona'] }}@if($f['suya']) <span style="color:#2563eb;font-weight:bold;font-size:12px;">· tu zona</span>@endif</td>
                <td style="padding:9px 14px;border-bottom:1px solid #f1f5f9;text-align:right;font-weight:bold;">${{ number_format($f['m2']) }}/m²</td>
            </tr>
            @endforeach
        </table>
        <p style="margin:0 0 22px;font-size:12px;color:#64748b;">Mediana de anuncios reales{{ $mercado['periodo'] ? ' · ' . $mercado['periodo']->locale('es')->isoFormat('MMMM YYYY') : '' }}. <a href="{{ $liga('mercado') }}" style="color:#2563eb;">Ver todas las zonas y tipos</a></p>
        @endif

        @if($post)
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e2e8f0;border-radius:10px;margin:0 0 22px;">
            <tr><td style="padding:16px 18px;">
                <p style="margin:0 0 4px;font-size:12px;color:#64748b;text-transform:uppercase;letter-spacing:.5px;">Para leer con calma</p>
                <p style="margin:0 0 8px;font-weight:bold;font-size:16px;color:#0d1d35;">{{ $post->title }}</p>
                @if($post->excerpt)<p style="margin:0 0 12px;font-size:14px;color:#475569;">{{ \Illuminate\Support\Str::limit(strip_tags($post->excerpt), 200) }}</p>@endif
                <a href="{{ $liga('articulo') }}" style="display:inline-block;background:#2563eb;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:10px 22px;border-radius:8px;">Leer el artículo</a>
            </td></tr>
        </table>
        @endif

        <p style="margin:0 0 10px;">Si tienes un inmueble, también puedes ver <a href="{{ $liga('calculadora') }}" style="color:#2563eb;font-weight:bold;">cuánto vale hoy</a>, sin compromiso.</p>
        <p style="margin:0 0 18px;">Y si conoces a alguien que quiera vender o rentar su inmueble, <a href="{{ $liga('referido') }}" style="color:#2563eb;font-weight:bold;">te lo agradecemos mucho</a>: lo atendemos con el mismo cuidado.</p>

        @if($asesor)<p style="margin:18px 0 0;font-weight:bold;">{{ $asesor }}<br><span style="font-weight:normal;color:#64748b;">Home del Valle</span></p>@endif
        <p style="margin:22px 0 0;font-size:12px;color:#94a3b8;">Recibes este correo porque nos compartiste tus datos en homedelvalle.mx. ¿Prefieres no recibirlo? <a href="{{ $baja }}" style="color:#94a3b8;">Darme de baja</a></p>
    </td></tr>
</table>
</td></tr></table>
</body></html>
