{{-- Ficha del inmueble (PDF para compradores/inquilinos) — 2026-11-29, docs/funcionalidades/ficha-inmueble-pdf.md
     Identidad de pdf/_brand_data.php (misma franja/pie que la Opinión de Valor). NUNCA número exterior; ubicación aproximada. --}}
@php
    include(resource_path('views/pdf/_brand_data.php'));
    $d = $ficha;
    $pie = 'Información de referencia sujeta a cambios y a disponibilidad. Precio, medidas y condiciones se confirman al agendar la visita. La ubicación del mapa es aproximada.';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>{{ $d['titulo'] }} — Home del Valle</title>
<style>
{!! $brandCssVars !!}
@if($brandFontB64)
@font-face { font-family: 'Inter'; font-style: normal; font-weight: 100 900; src: url('data:font/woff2;base64,{{ $brandFontB64 }}') format('woff2'); }
@endif
*, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }
@page { size: A4 portrait; margin: 0; }
html, body { font-family: 'Inter', -apple-system, Arial, sans-serif; font-size: 11px; color: #1e293b; background: #fff; line-height: 1.55; -webkit-font-smoothing: antialiased; }
* { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }

.page { width: 100%; height: 297mm; display: grid; grid-template-rows: auto 1fr auto; overflow: hidden; }
.page-break { break-after: page; page-break-after: always; }

.doc-hd { background: var(--hdv-navy); padding: 0 40px; height: 52px; display: flex; align-items: center; justify-content: space-between; border-bottom: 4px solid var(--hdv-accent); }
.doc-hd-logo img { height: 19px; width: auto; max-width: 150px; display: block; object-fit: contain; }
.doc-hd-logo-txt { font-size: 12px; font-weight: 800; color: #fff; }
.doc-hd-right { text-align: right; }
.doc-hd-tag { font-size: 8px; text-transform: uppercase; letter-spacing: 1.5px; color: rgba(199,210,254,.75); font-weight: 600; }
.doc-hd-folio { font-size: 8px; color: rgba(255,255,255,.4); letter-spacing: .5px; margin-top: 2px; }

.doc-ft { border-top: 1px solid #E2E8F0; padding: 8px 40px 6px; display: flex; justify-content: space-between; font-size: 8.5px; color: #94A3B8; }
.doc-ft strong { color: var(--hdv-navy); font-weight: 600; }
.doc-ft-legal { font-size: 7px; color: #B0B8C4; line-height: 1.5; padding: 0 40px 8px; }

.inner { padding: 18px 40px 10px; display: flex; flex-direction: column; gap: 14px; overflow: hidden; }
.sec-lbl { font-size: 8px; text-transform: uppercase; letter-spacing: 2px; color: #94A3B8; font-weight: 700; margin-bottom: 8px; }

/* Fotos de portada */
.fotos { display: grid; grid-template-columns: 2fr 1fr; grid-template-rows: 1fr 1fr; gap: 6px; height: 400px; }
.fotos.sola { grid-template-columns: 1fr; }
.fotos .f { background: #F1F5F9 center/cover no-repeat; border-radius: 6px; position: relative; overflow: hidden; }
.fotos .f.main { grid-row: 1 / span 2; }
.fotos.sola .f.main { grid-row: auto; }
.letrero { position: absolute; top: 12px; left: 12px; background: var(--hdv-navy); color: #fff; font-size: 9px; font-weight: 700; letter-spacing: 1.5px; text-transform: uppercase; padding: 5px 10px; border-radius: 4px; }
.sin-foto { display: flex; align-items: center; justify-content: center; color: #94A3B8; font-size: 10px; }

/* Título + precio */
.cab { display: flex; justify-content: space-between; align-items: flex-start; gap: 20px; }
.eyebrow { font-size: 8px; text-transform: uppercase; letter-spacing: 2px; color: var(--hdv-accent); font-weight: 700; margin-bottom: 3px; }
.titulo { font-size: 21px; font-weight: 800; color: var(--hdv-navy); letter-spacing: -.4px; line-height: 1.2; }
.ubic { font-size: 10.5px; color: #64748B; margin-top: 4px; }
.precio-box { border: 1px solid #E2E8F0; border-radius: 8px; padding: 10px 16px; text-align: right; min-width: 190px; }
.precio-lbl { font-size: 7.5px; text-transform: uppercase; letter-spacing: 1.5px; color: #94A3B8; font-weight: 700; }
.precio { font-size: 22px; font-weight: 800; color: var(--hdv-navy); letter-spacing: -.5px; line-height: 1.2; font-feature-settings: "tnum"; }
.precio small { font-size: 10px; font-weight: 600; color: #64748B; margin-left: 3px; }
.precio-sub { font-size: 9px; color: #64748B; }

/* Datos clave */
.datos { display: flex; border: 1px solid #E2E8F0; border-radius: 8px; }
.dato { flex: 1; text-align: center; padding: 10px 6px; border-right: 1px solid #E2E8F0; }
.dato:last-child { border-right: none; }
.dato-v { font-size: 17px; font-weight: 800; color: var(--hdv-navy); line-height: 1.2; font-feature-settings: "tnum"; }
.dato-l { font-size: 7.5px; text-transform: uppercase; letter-spacing: 1px; color: #94A3B8; font-weight: 600; margin-top: 2px; }

.desc { font-size: 10.5px; color: #334155; line-height: 1.65; }

/* Página 2 */
.dos-col { display: grid; grid-template-columns: 1.1fr 1fr; gap: 22px; }
.tabla { width: 100%; border-collapse: collapse; }
.tabla td { padding: 6px 0; border-bottom: 1px solid #F1F5F9; font-size: 10.5px; }
.tabla td:first-child { color: #64748B; }
.tabla td:last-child { text-align: right; font-weight: 600; color: var(--hdv-navy); }
.chips { display: flex; flex-wrap: wrap; gap: 5px; }
.chip { border: 1px solid #E2E8F0; border-radius: 4px; padding: 3px 8px; font-size: 9.5px; color: #334155; }
.mapa { border: 1px solid #E2E8F0; border-radius: 8px; overflow: hidden; }
.mapa img { width: 100%; display: block; }
.mapa-pie { font-size: 8.5px; color: #64748B; padding: 6px 10px; }
.galeria { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; }
.galeria .g { height: 165px; border-radius: 6px; background: #F1F5F9 center/cover no-repeat; }
.mas { font-size: 9px; color: #64748B; margin-top: 6px; }
.contacto { display: flex; align-items: center; gap: 12px; border: 1px solid #E2E8F0; border-left: 4px solid var(--hdv-accent); border-radius: 8px; padding: 12px 16px; }
.av { width: 50px; height: 50px; border-radius: 50%; background: var(--hdv-navy) center/cover no-repeat; color: #fff; font-weight: 800; font-size: 18px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.c-info { flex: 1; }
.c-nombre { font-size: 13px; font-weight: 800; color: var(--hdv-navy); }
.c-rol { font-size: 8.5px; text-transform: uppercase; letter-spacing: 1px; color: #94A3B8; margin-bottom: 4px; }
.c-dato { font-size: 9.5px; color: #334155; }
.qr { text-align: center; }
.qr img { width: 64px; height: 64px; display: block; margin: 0 auto 3px; }
.qr div { font-size: 7.5px; color: #64748B; text-transform: uppercase; letter-spacing: 1px; }
</style>
</head>
<body>

@php
    $hd = function (string $tag) use ($brandLogoSrcLight, $brandLogoSrc, $d) {
        $logo = $brandLogoSrcLight
            ? '<img src="' . $brandLogoSrcLight . '" alt="Home del Valle">'
            : '<div class="doc-hd-logo-txt">Home del Valle</div>';
        return '<div class="doc-hd"><div class="doc-hd-logo">' . $logo . '</div><div class="doc-hd-right"><div class="doc-hd-tag">' . e($tag) . '</div><div class="doc-hd-folio">' . e($d['ref'] . ' · ' . $d['fecha']) . '</div></div></div>';
    };
@endphp

@php
    $a = $d['asesor'];
    // Página 2 solo si hay algo que poner: características (cuando la descripción ocupó la pág. 1) o galería
    $conDesc = (bool) $d['descripcion'];
    $hayPag2 = $conDesc || count($d['galeria']) >= 3;   // 1–2 fotos sueltas no justifican otra hoja (están en línea, QR)
    $total = $hayPag2 ? 2 : 1;
@endphp

{{-- ═══ PÁGINA 1 — lo que vende ═══ --}}
<div class="page {{ $hayPag2 ? 'page-break' : '' }}">
    {!! $hd('Ficha del inmueble' . ($d['operacion'] ? ' · ' . $d['operacion'] : '')) !!}
    <div class="inner">
        <div class="fotos {{ count($d['fotos_apoyo']) ? '' : 'sola' }}">
            <div class="f main" @if($d['foto_principal']) style="background-image:url('{{ $d['foto_principal'] }}')" @endif>
                @if(!$d['foto_principal'])<div class="sin-foto" style="height:100%">Fotos disponibles en línea</div>@endif
                @if($d['letrero'])<span class="letrero">{{ $d['letrero'] }}</span>@endif
            </div>
            @foreach($d['fotos_apoyo'] as $f)
            <div class="f" style="background-image:url('{{ $f }}')"></div>
            @endforeach
        </div>

        <div class="cab">
            <div>
                <div class="eyebrow">{{ $d['tipo'] }}{{ $d['operacion'] ? ' en ' . mb_strtolower($d['operacion']) : '' }}</div>
                <div class="titulo">{{ $d['titulo'] }}</div>
                @if($d['ubicacion'])<div class="ubic">{{ $d['ubicacion'] }}</div>@endif
            </div>
            @if($d['precio'])
            <div class="precio-box">
                <div class="precio-lbl">{{ $d['precio_lbl'] }}</div>
                <div class="precio">{{ $d['precio'] }}<small>{{ $d['moneda'] }}</small></div>
                @if($d['precio_m2'])<div class="precio-sub">{{ $d['precio_m2'] }}</div>@endif
                @if($d['mantenimiento'])<div class="precio-sub">{{ $d['mantenimiento'] }}</div>@endif
            </div>
            @endif
        </div>

        @if(count($d['datos']))
        <div class="datos">
            @foreach($d['datos'] as [$v, $l])
            <div class="dato"><div class="dato-v">{{ $v }}</div><div class="dato-l">{{ $l }}</div></div>
            @endforeach
        </div>
        @endif

        <div class="dos-col">
            <div>
                @if($conDesc)
                <div class="sec-lbl">Descripción</div>
                <p class="desc">{{ $d['descripcion'] }}</p>
                @else
                @include('pdf._ficha-caracteristicas', ['d' => $d])
                @endif
            </div>
            <div style="display:flex;flex-direction:column;gap:14px;">
                <div>
                    <div class="sec-lbl">Ubicación aproximada</div>
                    @if($d['mapa'])
                    <div class="mapa">
                        <img src="{{ $d['mapa'] }}" alt="Zona aproximada">
                        <div class="mapa-pie">{{ $d['zona_txt'] ?: 'Zona aproximada' }} · la dirección exacta se comparte al agendar la visita.</div>
                    </div>
                    @else
                    <div class="mapa"><div class="mapa-pie" style="padding:12px;font-size:10px;">
                        <strong style="color:var(--hdv-navy);font-size:11px;">{{ $d['zona_txt'] ?: 'Ciudad de México' }}</strong><br>La dirección exacta se comparte al agendar la visita.
                    </div></div>
                    @endif
                </div>
                <div>
                    <div class="sec-lbl">Agenda tu visita</div>
                    <div class="contacto">
                        <div class="av" @if($a['foto']) style="background-image:url('{{ $a['foto'] }}')" @endif>@if(!$a['foto']){{ mb_strtoupper(mb_substr($a['nombre'], 0, 1)) }}@endif</div>
                        <div class="c-info">
                            <div class="c-nombre">{{ $a['nombre'] }}</div>
                            <div class="c-rol">{{ $a['rol'] }}</div>
                            @if($a['telefono'])<div class="c-dato">Tel. / WhatsApp: {{ $a['telefono'] }}</div>@endif
                            @if($a['correo'])<div class="c-dato">{{ $a['correo'] }}</div>@endif
                        </div>
                        @if($d['qr'])
                        <div class="qr"><img src="{{ $d['qr'] }}" alt="QR"><div>Fotos en línea</div></div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div>
        <div class="doc-ft"><span><strong>Home del Valle</strong> · Bienes Raíces · homedelvalle.mx</span><span>{{ $d['ref'] }} · Página 1 de {{ $total }}</span></div>
        @unless($hayPag2)<div class="doc-ft-legal">{{ $pie }}</div>@endunless
    </div>
</div>

@if($hayPag2)
{{-- ═══ PÁGINA 2 — lo que confirma ═══ --}}
<div class="page">
    {!! $hd('Ficha del inmueble · Detalle') !!}
    <div class="inner">
        @if($conDesc)
        <div class="dos-col">
            <div>@include('pdf._ficha-caracteristicas', ['d' => $d, 'sinAmenidades' => true])</div>
            <div>
                @if(count($d['amenidades']))
                <div class="sec-lbl">Amenidades</div>
                <div class="chips">@foreach($d['amenidades'] as $am)<span class="chip">{{ $am }}</span>@endforeach</div>
                @endif
            </div>
        </div>
        @endif

        @if(count($d['galeria']) >= 3 || ($conDesc && count($d['galeria'])))
        <div>
            <div class="sec-lbl">Galería</div>
            <div class="galeria">@foreach($d['galeria'] as $g)<div class="g" style="background-image:url('{{ $g }}')"></div>@endforeach</div>
            @if($d['fotos_mas'])<div class="mas">+{{ $d['fotos_mas'] }} {{ $d['fotos_mas'] == 1 ? 'foto más' : 'fotos más' }} en línea (escanea el código de la página 1).</div>@endif
        </div>
        @endif
    </div>
    <div>
        <div class="doc-ft"><span><strong>Home del Valle</strong> · Bienes Raíces · homedelvalle.mx</span><span>{{ $d['ref'] }} · Página 2 de 2</span></div>
        <div class="doc-ft-legal">{{ $pie }}</div>
    </div>
</div>
@endif
</body>
</html>
