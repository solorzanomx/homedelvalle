@php
    $nombre = $asesor->full_name ?? $asesor->name;
    $cargo = $asesor->title ?: 'Asesor inmobiliario';
@endphp
<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Home del Valle</title></head>
<body style="margin:0;padding:0;background:#F1F4F8;font-family:-apple-system,'Segoe UI',Arial,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#F1F4F8;">
<tr><td align="center" style="padding:32px 14px;">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px;max-width:600px;background:#FFFFFF;border:1px solid #E6EAF1;border-radius:16px;overflow:hidden;">
    <tr><td style="background:#0E304B;padding:18px 30px;"><div style="font-size:11px;color:#8FA9D2;font-weight:700;letter-spacing:.5px;">HOME DEL VALLE</div></td></tr>
    <tr><td style="padding:28px 30px 10px;font-size:15px;line-height:1.7;color:#334155;">{!! nl2br(e($texto)) !!}</td></tr>
    @foreach($botones ?? [] as $bt)
    <tr><td style="padding:6px 30px 6px;"><a href="{{ $bt['url'] }}" style="display:inline-block;background:#2563eb;color:#fff;text-decoration:none;font-weight:700;font-size:14px;padding:11px 20px;border-radius:10px;">{{ $bt['texto'] }}</a></td></tr>
    @endforeach
    <tr><td style="padding:14px 30px 26px;">
        <div style="font-size:14px;font-weight:700;color:#0E304B;">{{ $nombre }}</div>
        <div style="font-size:13px;color:#64748b;">{{ $cargo }} · Home del Valle</div>
        @if($asesor->phone)<div style="font-size:13px;color:#64748b;">{{ $asesor->phone }}</div>@endif
    </td></tr>
    @if($cita)
    <tr><td style="padding:0 30px 26px;">
        <div style="border-left:3px solid #CBD5E1;padding:2px 0 2px 12px;font-size:13px;line-height:1.6;color:#64748b;">
            <div style="margin-bottom:4px;">El {{ $cita->created_at->locale('es')->isoFormat('D [de] MMMM [a las] H:mm') }}, {{ $cliente->name }} escribió:</div>
            {!! nl2br(e(\Illuminate\Support\Str::limit((string) $cita->body, 3000))) !!}
        </div>
    </td></tr>
    @endif
</table>
</td></tr>
</table>
</body>
</html>
