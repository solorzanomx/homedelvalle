{{-- Nutrición mensual de leads (docs/funcionalidades/nutricion-leads.md). Un artículo de su tema, sin vender. --}}
<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:24px 0;">
<tr><td align="center">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden;">
    <tr><td style="background:#1e1b4b;padding:18px 28px;color:#ffffff;font-size:15px;font-weight:bold;letter-spacing:.5px;">HOME DEL VALLE</td></tr>
    <tr><td style="padding:28px;font-size:15px;line-height:1.6;">
        <p style="margin:0 0 14px;">Hola{{ $nombre ? ' ' . $nombre : '' }}:</p>
        <p style="margin:0 0 18px;">{{ $intro }}:</p>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e2e8f0;border-radius:10px;margin:0 0 22px;">
            <tr><td style="padding:16px 18px;">
                <p style="margin:0 0 8px;font-weight:bold;font-size:16px;color:#1e1b4b;">{{ $post->title }}</p>
                @if($post->excerpt)<p style="margin:0 0 12px;font-size:14px;color:#475569;">{{ \Illuminate\Support\Str::limit(strip_tags($post->excerpt), 220) }}</p>@endif
                <a href="{{ $liga }}" style="display:inline-block;background:#2563eb;color:#ffffff;text-decoration:none;font-weight:bold;font-size:14px;padding:10px 22px;border-radius:8px;">Leer el artículo</a>
            </td></tr>
        </table>
        @if(! empty($guia))
        <p style="margin:0 0 18px;">También te dejo nuestra <a href="{{ $guia }}" style="color:#2563eb;font-weight:bold;">guía paso a paso de la herencia sin testamento</a>: quién hereda, qué papeles necesitas, cuánto tarda y cómo ahorrar en el trámite.</p>
        @endif
        <p style="margin:0;">Si te surge cualquier duda sobre tu caso, responde este correo y con gusto te ayudo.</p>
        @if($asesor)<p style="margin:18px 0 0;font-weight:bold;">{{ $asesor }}<br><span style="font-weight:normal;color:#64748b;">Home del Valle</span></p>@endif
        <p style="margin:22px 0 0;font-size:12px;color:#94a3b8;">¿Prefieres no recibir estos correos? <a href="{{ $baja }}" style="color:#94a3b8;">Darme de baja</a></p>
    </td></tr>
</table>
</td></tr></table>
</body></html>
