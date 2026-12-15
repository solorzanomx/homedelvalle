{{-- Aviso al dueño (App\Mail\Portal\AvisoDuenoMail, 2026-12-03). Mismo estilo que visit-confirmed-owner. --}}
<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>{{ $titulo }}</title></head>
<body style="margin:0;padding:0;background:#F1F4F8;font-family:'Segoe UI',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#F1F4F8;padding:32px 16px;">
<tr><td align="center">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;">
  <tr><td align="center" style="padding-bottom:24px;"><img src="{{ url('img/email/logo-azul.png') }}" alt="Home del Valle" style="height:32px;display:block;"></td></tr>
  <tr><td style="background:#fff;border-radius:16px;border:1px solid #E6EAF1;padding:36px 32px;box-shadow:0 2px 16px rgba(0,0,0,.06);">
    <p style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:#1D4ED8;margin:0 0 12px;">{{ $eyebrow }}</p>
    <h1 style="font-size:22px;font-weight:800;color:#0E304B;margin:0 0 12px;line-height:1.3;">{{ $titulo }}</h1>
    <p style="font-size:15px;color:#5A6573;line-height:1.6;margin:0 0 22px;">{{ $texto }}</p>
    @if($filas)
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#F6F8FB;border-radius:12px;padding:16px 20px;margin-bottom:24px;">
      @foreach($filas as $k => $v)
      <tr>
        <td style="font-size:12px;color:#9AA6B5;padding:6px 0;">{{ $k }}</td>
        <td align="right" style="font-size:15px;font-weight:700;color:#0E304B;padding:6px 0;">{{ $v }}</td>
      </tr>
      @endforeach
    </table>
    @endif
    @if($nota)
    <p style="font-size:14px;color:#0E304B;background:#EFF6FF;border-radius:10px;padding:12px 14px;margin:0 0 24px;line-height:1.5;">{{ $nota }}</p>
    @endif
    @if($botonTexto)
    <table width="100%" cellpadding="0" cellspacing="0"><tr><td align="center">
      <a href="{{ rtrim(config('portal.url'), '/') }}{{ $botonRuta }}" style="display:inline-block;background:#0E304B;color:#fff;font-size:15px;font-weight:700;padding:14px 32px;border-radius:10px;text-decoration:none;">{{ $botonTexto }} &rarr;</a>
    </td></tr></table>
    @endif
  </td></tr>
  <tr><td align="center" style="padding-top:20px;font-size:12px;color:#9AA6B5;line-height:1.8;">
    <strong style="color:#475569;">Home del Valle</strong><br>
    <a href="{{ rtrim(config('portal.url'), '/') }}/cuenta" style="color:#9AA6B5;">Gestionar notificaciones</a>
  </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
