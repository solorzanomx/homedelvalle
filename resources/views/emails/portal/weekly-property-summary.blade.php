{{-- Resumen semanal al dueño (2026-12-03): embudo de promoción de la semana + acumulado (App\Support\PromocionInmueble). --}}
@php
    $nombre = mb_convert_case(explode(' ', trim($owner->name))[0], MB_CASE_TITLE);
    $lugar = collect([$property->address, $property->marketColonia?->name ?? $property->colony])->filter()->implode(', ');
    $filas = array_filter([
        ['Lo vieron en internet', $semana['vistas'], $total['vistas']],
        $total['exposicion'] ? ['Apareció en búsquedas de portales', $semana['exposicion'], $total['exposicion']] : null,
        ['Se lo enviamos a interesados', $semana['enviado_a'], $total['enviado_a']],
        ['Preguntaron por él', $semana['contactos'], $total['contactos']],
        ['Lo visitaron', $semana['visitas'], $total['visitas']],
        ['Nos dieron su opinión', $semana['opiniones']['total'], $total['opiniones']['total']],
    ]);
@endphp
<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Tu inmueble esta semana</title></head>
<body style="margin:0;padding:0;background:#F1F4F8;font-family:'Segoe UI',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#F1F4F8;padding:32px 16px;">
<tr><td align="center">
<table width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;">
  <tr><td align="center" style="padding-bottom:24px;"><img src="{{ url('img/email/logo-azul.png') }}" alt="Home del Valle" style="height:32px;display:block;"></td></tr>
  <tr><td style="background:#fff;border-radius:16px;border:1px solid #E6EAF1;padding:34px 30px;box-shadow:0 2px 16px rgba(0,0,0,.06);">
    <p style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:#1D4ED8;margin:0 0 10px;">Tu inmueble esta semana</p>
    <h1 style="font-size:21px;font-weight:800;color:#0E304B;margin:0 0 8px;line-height:1.3;">Hola {{ $nombre }}, así va la promoción</h1>
    <p style="font-size:14px;color:#5A6573;margin:0 0 22px;">{{ $lugar }} · del {{ $weekStart->locale('es')->isoFormat('D [de] MMMM') }} a hoy</p>
    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin-bottom:22px;">
      <tr>
        <td style="font-size:11px;color:#9AA6B5;padding:0 0 8px;"></td>
        <td align="right" style="font-size:11px;font-weight:700;color:#9AA6B5;padding:0 0 8px;">ESTA SEMANA</td>
        <td align="right" style="font-size:11px;font-weight:700;color:#9AA6B5;padding:0 0 8px 12px;">DESDE QUE SE PUBLICÓ</td>
      </tr>
      @foreach($filas as [$txt, $s, $t])
      <tr>
        <td style="font-size:14px;color:#334155;padding:9px 0;border-top:1px solid #EEF1F5;">{{ $txt }}</td>
        <td align="right" style="font-size:16px;font-weight:800;color:#0E304B;padding:9px 0;border-top:1px solid #EEF1F5;">{{ number_format($s) }}</td>
        <td align="right" style="font-size:14px;color:#64748B;padding:9px 0 9px 12px;border-top:1px solid #EEF1F5;">{{ number_format($t) }}</td>
      </tr>
      @endforeach
    </table>
    @if($total['opiniones']['frase'])
    <p style="font-size:14px;color:#0E304B;background:#EFF6FF;border-radius:10px;padding:12px 14px;margin:0 0 22px;line-height:1.5;"><strong>Lo que dicen quienes lo visitan:</strong> {{ $total['opiniones']['frase'] }}</p>
    @endif
    <table width="100%" cellpadding="0" cellspacing="0"><tr><td align="center">
      <a href="{{ $portalUrl }}" style="display:inline-block;background:#0E304B;color:#fff;font-size:15px;font-weight:700;padding:14px 32px;border-radius:10px;text-decoration:none;">Ver el detalle &rarr;</a>
    </td></tr></table>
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
