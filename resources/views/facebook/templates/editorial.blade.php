{{--
    Lámina editorial de redes (2026-12-10, docs/funcionalidades/redes-plan-mensual.md). Una lámina por render, 1080×1350.
    Colores SOLO de la marca (resources/css/app.css: brand-50 #F0F7FF, brand-300 #93C5FD, brand-500 #3B82C4,
    brand-700 #1E3A5F, brand-950 #0C1A2E), tipografía Inter (la de los documentos), logo azul en claro y blanco en oscuro.
    Variables: $s (lámina), $n (1-based), $total, $foto (data URI o null), $logoAzul, $logoBlanco, $font.
--}}
<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><style>
{!! $font ? "@font-face{font-family:Inter;src:url('{$font}') format('woff2');font-weight:100 900}" : '' !!}
*{box-sizing:border-box;margin:0;padding:0}
body{width:1080px;height:1350px;overflow:hidden;font-family:Inter,-apple-system,Arial,sans-serif;-webkit-font-smoothing:antialiased;color:#0C1A2E}
.h{font-weight:800;letter-spacing:-0.035em}
.lbl{font-size:20px;letter-spacing:.26em;font-weight:700;text-transform:uppercase}
.logo{position:absolute;height:44px}
.pag{position:absolute;bottom:64px;left:90px;font-size:20px;color:#64748B;font-weight:600}
.acento{color:#93C5FD}
.raya{height:6px;width:90px;border-radius:3px}
.full{position:relative;width:1080px;height:1350px;background-size:cover;background-position:center}
</style></head><body>
@php $tipo = $s['tipo'] ?? 'punto'; $bg = $foto ? "background-image:url('{$foto}')" : 'background:#1E3A5F'; @endphp

@if($tipo === 'portada')
<div class="full" style="{{ $bg }}">
    <div style="position:absolute;inset:0;background:linear-gradient(180deg,rgba(12,26,46,.18) 0%,rgba(12,26,46,0) 30%,rgba(12,26,46,.92) 100%)"></div>
    @if(!empty($s['etiqueta']))<div class="lbl" style="position:absolute;top:70px;left:80px;color:#fff">{{ $s['etiqueta'] }}</div>@endif
    <div style="position:absolute;left:80px;right:80px;bottom:150px;color:#fff">
        <div class="h" style="font-size:{{ mb_strlen(($s['titulo'] ?? '') . ($s['resalte'] ?? '')) > 60 ? 80 : 96 }}px;line-height:1.02">{{ $s['titulo'] ?? '' }}</div>
        @if(!empty($s['resalte']))<div class="h acento" style="font-size:{{ mb_strlen(($s['titulo'] ?? '') . $s['resalte']) > 60 ? 80 : 96 }}px;line-height:1.02;margin-top:10px">{{ $s['resalte'] }}</div>@endif
        @if($total > 1)<div style="margin-top:46px;font-size:24px;letter-spacing:.12em;font-weight:600;opacity:.9">DESLIZA →</div>@endif
    </div>
    @if($logoBlanco)<img class="logo" src="{{ $logoBlanco }}" style="bottom:60px;right:80px">@endif
</div>

@elseif($tipo === 'punto' || ($tipo === 'foto_texto' && ! $foto))
<div style="width:1080px;height:1350px;padding:110px 90px;position:relative;background:#F0F7FF">
    <div class="h" style="font-size:170px;color:#3B82C4;line-height:1">{{ str_pad((string) ($s['num'] ?? $n - 1), 2, '0', STR_PAD_LEFT) }}</div>
    <div class="raya" style="background:#1E3A5F;margin:44px 0 54px"></div>
    <div class="h" style="font-size:{{ mb_strlen($s['titulo'] ?? '') > 55 ? 72 : 88 }}px;line-height:1.05">{{ $s['titulo'] ?? '' }}</div>
    @if(!empty($s['texto']))<div style="font-size:{{ mb_strlen($s['texto']) > 170 ? 36 : 40 }}px;line-height:1.5;margin-top:50px;color:#475569;max-width:880px">{{ $s['texto'] }}</div>@endif
    <div class="pag">{{ $n - 1 }} / {{ $total - 2 }}</div>
    @if($logoAzul)<img class="logo" src="{{ $logoAzul }}" style="bottom:52px;right:90px">@endif
</div>

@elseif($tipo === 'foto_texto')
<div style="width:1080px;height:1350px;position:relative;background:#fff">
    <div style="height:740px;{{ $bg }};background-size:cover;background-position:center"></div>
    <div style="padding:66px 90px">
        <div class="h" style="font-size:44px;color:#3B82C4">{{ str_pad((string) ($s['num'] ?? $n - 1), 2, '0', STR_PAD_LEFT) }}</div>
        <div class="h" style="font-size:{{ mb_strlen($s['titulo'] ?? '') > 55 ? 54 : 62 }}px;line-height:1.07;margin-top:14px">{{ $s['titulo'] ?? '' }}</div>
        @if(!empty($s['texto']))<div style="font-size:29px;line-height:1.48;color:#475569;margin-top:24px">{{ $s['texto'] }}</div>@endif
    </div>
    <div class="pag">{{ $n - 1 }} / {{ $total - 2 }}</div>
    @if($logoAzul)<img class="logo" src="{{ $logoAzul }}" style="bottom:52px;right:90px">@endif
</div>

@elseif($tipo === 'cierre')
<div style="width:1080px;height:1350px;padding:140px 90px;position:relative;background:linear-gradient(160deg,#1E3A5F 0%,#0C1A2E 75%);color:#fff">
    <div class="h" style="font-size:86px;line-height:1.05">{{ $s['titulo'] ?? '¿Te sirvió?' }}</div>
    @if(!empty($s['resalte']))<div class="h" style="font-size:86px;line-height:1.05;margin-top:6px"><span class="acento">{{ $s['resalte'] }}</span>{{ !empty($s['resto']) ? ' ' . $s['resto'] : '' }}</div>@endif
    <div class="raya" style="background:#3B82C4;margin:70px 0 50px"></div>
    @if(!empty($s['texto']))<div style="font-size:32px;line-height:1.5;color:#DBEAFE;max-width:860px">{{ $s['texto'] }}</div>@endif
    @if($logoBlanco)<img class="logo" src="{{ $logoBlanco }}" style="bottom:70px;left:90px;height:58px">@endif
</div>

@elseif($tipo === 'mito')
<div style="width:1080px;height:1350px;padding:150px 100px;position:relative;background:#fff;display:flex;flex-direction:column;justify-content:center">
    <div class="lbl" style="color:#94A3B8">{{ $s['etiqueta_mito'] ?? 'Mito' }}</div>
    <div class="h" style="font-size:{{ mb_strlen($s['mito'] ?? '') > 60 ? 64 : 78 }}px;line-height:1.08;margin-top:22px;color:#1E3A5F">«{{ trim($s['mito'] ?? '', '«»"') }}»</div>
    <div style="margin:70px 0 0;padding:56px;background:#F0F7FF;border-left:10px solid #3B82C4;border-radius:6px">
        <div class="lbl" style="color:#3B82C4">{{ $s['etiqueta_realidad'] ?? 'Realidad' }}</div>
        <div style="font-size:{{ mb_strlen($s['realidad'] ?? '') > 150 ? 36 : 42 }}px;line-height:1.42;margin-top:20px">{!! \App\Support\RedesEditorial::negritas($s['realidad'] ?? '') !!}</div>
    </div>
    @if($logoAzul)<img class="logo" src="{{ $logoAzul }}" style="bottom:70px;left:100px">@endif
</div>

@elseif($tipo === 'dato')
<div style="width:1080px;height:1350px;padding:120px 90px;position:relative;background:linear-gradient(160deg,#1E3A5F 0%,#0C1A2E 80%);color:#fff">
    <div class="lbl" style="color:#93C5FD">{{ $s['etiqueta'] ?? 'Tu colonia en un dato' }}</div>
    <div class="h" style="font-size:72px;line-height:1.05;margin-top:40px">{{ $s['zona'] ?? '' }}</div>
    <div class="raya" style="background:#3B82C4;margin:56px 0 64px"></div>
    <div style="font-size:30px;color:#DBEAFE;font-weight:600">{{ $s['antes'] ?? 'Departamento en venta, precio por m²' }}</div>
    <div class="h" style="font-size:176px;line-height:1;margin-top:18px">{{ $s['cifra'] ?? '' }}</div>
    @if(!empty($s['rango']))<div style="font-size:30px;color:#93C5FD;margin-top:24px;font-weight:600">{{ $s['rango'] }}</div>@endif
    @if(!empty($s['texto']))<div style="font-size:31px;line-height:1.5;color:#DBEAFE;margin-top:60px;max-width:880px">{{ $s['texto'] }}</div>@endif
    @if(!empty($s['fuente']))<div style="position:absolute;bottom:150px;left:90px;right:90px;font-size:21px;color:#94A3B8">{{ $s['fuente'] }}</div>@endif
    @if($logoBlanco)<img class="logo" src="{{ $logoBlanco }}" style="bottom:66px;left:90px;height:52px">@endif
</div>

@elseif($tipo === 'fecha' && $foto)
{{-- Fecha con la foto del tema (RedesImagen): foto a sangre, degradado azul de la marca abajo, texto en blanco --}}
<div class="full" style="{{ $bg }}">
    <div style="position:absolute;inset:0;background:linear-gradient(180deg,rgba(12,26,46,.25) 0%,rgba(12,26,46,0) 28%,rgba(12,26,46,.25) 55%,rgba(12,26,46,.93) 100%)"></div>
    <div class="lbl" style="position:absolute;top:70px;left:80px;color:#fff">{{ $s['etiqueta'] ?? '' }}</div>
    <div style="position:absolute;left:80px;right:80px;bottom:150px;color:#fff">
        <div class="h" style="font-size:{{ mb_strlen(($s['titulo'] ?? '') . ($s['resalte'] ?? '')) > 55 ? 78 : 92 }}px;line-height:1.02">{{ $s['titulo'] ?? '' }}</div>
        @if(!empty($s['resalte']))<div class="h acento" style="font-size:{{ mb_strlen(($s['titulo'] ?? '') . $s['resalte']) > 55 ? 78 : 92 }}px;line-height:1.02;margin-top:8px">{{ $s['resalte'] }}</div>@endif
        @if(!empty($s['texto']))<div style="font-size:32px;line-height:1.45;margin-top:34px;color:#DBEAFE;max-width:880px">{{ $s['texto'] }}</div>@endif
    </div>
    @if($logoBlanco)<img class="logo" src="{{ $logoBlanco }}" style="bottom:60px;right:80px">@endif
</div>

@elseif($tipo === 'fecha')
@php $solemne = ($s['tono'] ?? '') === 'solemne'; @endphp
<div style="width:1080px;height:1350px;padding:130px 90px;position:relative;display:flex;flex-direction:column;justify-content:center;{{ $solemne ? 'background:#fff' : 'background:linear-gradient(160deg,#F0F7FF 0%,#DBEAFE 100%)' }}">
    <div class="lbl" style="color:{{ $solemne ? '#64748B' : '#3B82C4' }}">{{ $s['etiqueta'] ?? '' }}</div>
    <div class="raya" style="background:{{ $solemne ? '#94A3B8' : '#1E3A5F' }};margin:40px 0 56px"></div>
    <div class="h" style="font-size:{{ mb_strlen(($s['titulo'] ?? '') . ($s['resalte'] ?? '')) > 55 ? 84 : 100 }}px;line-height:1.02;color:{{ $solemne ? '#1E3A5F' : '#0C1A2E' }}">{{ $s['titulo'] ?? '' }}</div>
    @if(!empty($s['resalte']))<div class="h" style="font-size:{{ mb_strlen(($s['titulo'] ?? '') . $s['resalte']) > 55 ? 84 : 100 }}px;line-height:1.02;margin-top:8px;color:{{ $solemne ? '#64748B' : '#3B82C4' }}">{{ $s['resalte'] }}</div>@endif
    @if(!empty($s['texto']))<div style="font-size:38px;line-height:1.5;margin-top:56px;color:#475569;max-width:880px">{{ $s['texto'] }}</div>@endif
    @if($logoAzul)<img class="logo" src="{{ $logoAzul }}" style="bottom:70px;left:90px">@endif
</div>

@elseif($tipo === 'foto')
<div class="full" style="{{ $bg }}">
    @if(!empty($s['titulo']) || !empty($s['texto']))
    <div style="position:absolute;left:0;right:0;bottom:0;height:340px;background:linear-gradient(180deg,rgba(12,26,46,0),rgba(12,26,46,.78))"></div>
    <div style="position:absolute;left:70px;right:260px;bottom:76px;color:#fff">
        @if(!empty($s['titulo']))<div class="h" style="font-size:54px;line-height:1.05">{{ $s['titulo'] }}</div>@endif
        @if(!empty($s['texto']))<div style="font-size:30px;margin-top:10px;color:#DBEAFE">{{ $s['texto'] }}</div>@endif
    </div>
    @endif
    @if($logoBlanco && $n === 1)<img class="logo" src="{{ $logoBlanco }}" style="bottom:80px;right:70px;height:40px">@endif
</div>

@elseif($tipo === 'estado')
<div class="full" style="{{ $bg }}">
    <div style="position:absolute;inset:0;background:linear-gradient(180deg,rgba(12,26,46,.05) 0%,rgba(12,26,46,0) 40%,rgba(12,26,46,.88) 100%)"></div>
    <div style="position:absolute;top:70px;left:80px;background:#fff;color:#1E3A5F;padding:20px 36px;border-radius:999px;font-size:26px" class="lbl">{{ $s['estado'] ?? 'Rentado' }}</div>
    <div style="position:absolute;left:80px;right:80px;bottom:150px;color:#fff">
        <div class="h" style="font-size:86px;line-height:1.03">{{ $s['titulo'] ?? '' }}</div>
        @if(!empty($s['texto']))<div style="font-size:32px;line-height:1.45;margin-top:30px;color:#DBEAFE;max-width:860px">{{ $s['texto'] }}</div>@endif
    </div>
    @if($logoBlanco)<img class="logo" src="{{ $logoBlanco }}" style="bottom:60px;right:80px">@endif
</div>
@endif
</body></html>
