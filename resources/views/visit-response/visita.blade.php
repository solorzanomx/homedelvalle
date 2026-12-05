{{--
  "Tu visita" (2026-12-04, docs/funcionalidades/agendar-visitas.md): lo que abre la persona desde WhatsApp o el correo.
  Inmueble con dirección y mapa, fecha y hora, quién lo atiende y el botón para confirmar (POST: abrir no confirma).
--}}
@php
    $p = $v->property;
    $cancelada = in_array($v->outcome, ['cancelada', 'cancelled'], true);
    $paso = $v->completed_at || $v->scheduled_at->lt(now()->subHours(2));
    $direccion = collect([$p?->address, $p?->interior_number ? 'Int. ' . $p->interior_number : null, $p?->marketColonia?->name ?? $p?->colony, 'CDMX'])->filter()->implode(', ');
    $mapa = $p?->google_maps_url ?: ($direccion ? 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($direccion) : null);
    $foto = $p?->cover_photo_url;
    $asesor = $v->asesor();   // el responsable del cliente (no quien agendó)
    $telAsesor = preg_replace('/\D/', '', (string) ($asesor?->whatsapp ?: $asesor?->phone ?: '5513450978'));
    $telAsesor = strlen($telAsesor) === 10 ? '52' . $telAsesor : $telAsesor;
    $nombre = explode(' ', trim((string) $v->contactName()))[0] ?? '';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Tu visita — Home del Valle</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:'Plus Jakarta Sans',-apple-system,'Segoe UI',Arial,sans-serif;background:#F1F4F8;min-height:100vh;display:flex;justify-content:center;padding:24px 16px;color:#0E304B;}
.card{background:#fff;border-radius:20px;border:1px solid #E6EAF1;max-width:520px;width:100%;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,.06);}
.foto{width:100%;height:220px;object-fit:cover;display:block;background:#E6EAF1;}
.cuerpo{padding:26px 24px 28px;}
.logo{height:30px;display:block;margin-bottom:18px;}
h1{font-size:22px;font-weight:800;letter-spacing:-.3px;margin-bottom:6px;}
.sub{font-size:15px;color:#5A6573;margin-bottom:20px;}
.det{background:#F6F8FB;border-radius:14px;padding:16px 18px;margin-bottom:18px;}
.fila{margin-bottom:12px;}.fila:last-child{margin-bottom:0;}
.et{font-size:11px;font-weight:800;letter-spacing:.6px;text-transform:uppercase;color:#9AA6B5;margin-bottom:2px;}
.val{font-size:16px;font-weight:700;}
.btn{display:block;width:100%;padding:15px;border-radius:12px;font-family:inherit;font-size:16px;font-weight:700;text-align:center;text-decoration:none;border:0;cursor:pointer;margin-bottom:10px;}
.azul{background:#0E304B;color:#fff;}.blanco{background:#fff;color:#2270B0;border:1.5px solid #2270B0;}.verde{background:#16a34a;color:#fff;}
.aviso{border-radius:12px;padding:14px 16px;font-weight:700;margin-bottom:16px;}
.ok{background:#ECFDF5;color:#166534;}.mal{background:#FEF2F2;color:#991B1B;}.info{background:#EFF6FF;color:#1E3A8A;}
.mini{display:block;text-align:center;font-size:14px;color:#5A6573;margin-top:6px;}
.pie{margin-top:22px;font-size:12px;color:#9AA6B5;text-align:center;line-height:1.7;}
</style>
</head>
<body>
<div class="card">
    @if($foto)<img src="{{ $foto }}" alt="" class="foto">@endif
    <div class="cuerpo">
        <img src="{{ url('img/email/logo-azul.png') }}" alt="Home del Valle" class="logo">
        <h1>{{ $nombre ? "{$nombre}, esta" : 'Esta' }} es tu visita</h1>
        <div class="sub">{{ $p?->title ?? 'Inmueble' }}</div>

        @if($cancelada)
            <div class="aviso mal">Esta visita se canceló. Escríbenos para buscar otro día.</div>
        @elseif($paso)
            <div class="aviso info">Esta visita ya pasó. ¡Gracias por venir!</div>
        @elseif($v->confirmed_at)
            <div class="aviso ok">✓ Ya confirmaste tu asistencia. ¡Te esperamos!</div>
        @endif

        <div class="det">
            <div class="fila"><div class="et">Cuándo</div><div class="val">{{ ucfirst($v->scheduled_at->locale('es')->isoFormat('dddd D [de] MMMM')) }} · {{ $v->scheduled_at->format('g:i') }} {{ $v->scheduled_at->hour < 12 ? 'am' : 'pm' }}</div></div>
            @if($direccion)<div class="fila"><div class="et">Dirección</div><div class="val">{{ $direccion }}</div></div>@endif
            @if($asesor)<div class="fila"><div class="et">Te atiende</div><div class="val">{{ $asesor->name }}</div></div>@endif
        </div>

        @if(! $cancelada && ! $paso && ! $v->confirmed_at)
            <form method="POST" action="{{ route('visit.confirm.submit', $v->visit_token) }}">@csrf
                <button type="submit" class="btn azul">✓ Confirmo mi asistencia</button>
            </form>
        @endif
        @if($mapa && ! $cancelada)<a class="btn blanco" href="{{ $mapa }}" target="_blank" rel="noopener">📍 Cómo llegar</a>@endif
        @if(! $cancelada && ! $paso)
            <a class="btn blanco" href="{{ route('visit.reschedule', $v->visit_token) }}">Necesito cambiar la fecha u hora</a>
        @endif
        @if($telAsesor)<a class="btn verde" href="https://wa.me/{{ $telAsesor }}" target="_blank" rel="noopener">💬 Escribirle a {{ $asesor?->name ? explode(' ', $asesor->name)[0] : 'tu asesor' }}</a>@endif
        @if(! $cancelada && ! $paso)<a class="mini" href="{{ $v->urlCalendario() }}">📅 Guardar en mi calendario</a>@endif

        <div class="pie"><strong>Home del Valle Bienes Raíces</strong><br>+52 55 1345 0978 · contacto@homedelvalle.mx</div>
    </div>
</div>
</body>
</html>
