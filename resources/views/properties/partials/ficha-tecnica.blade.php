@php include(resource_path('views/pdf/_brand_data.php')); @endphp
{{--
  Ficha Técnica de Predio — para CONSTRUCTORAS (2026-11-27).
  Datos en App\Support\FichaPredioData ($d). Reglas: nunca análisis interno (ROI, veredicto,
  oferta sugerida); con $d['ocultar_numero'] no aparece el número exterior en ningún texto.
  Ver docs/funcionalidades/ficha-tecnica-constructoras.md
--}}
@php
    $m2  = fn ($v, $dec = 0) => $v !== null && $v !== '' ? number_format((float) $v, $dec) . ' m²' : '—';
    $mxn = fn ($v) => $v ? '$' . number_format((float) $v, 0) : '—';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Ficha Técnica — {{ $folio }}</title>
<style>
{!! $brandCssVars ?? '' !!}
@if($brandFontB64)
@font-face {
    font-family: 'Inter';
    font-style: normal;
    font-weight: 100 900;
    font-display: swap;
    src: url('data:font/woff2;base64,{{ $brandFontB64 }}') format('woff2');
}
@endif

*, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }
@page { size: 215.9mm 279.4mm; }

body {
    font-family: 'Inter', Arial, sans-serif;
    background: #fff;
    color: #1e293b;
    font-size: 10px;
    line-height: 1.5;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

.eyebrow { font-size: 8.5px; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; color: #64748b; }
.doc-title { font-size: 20px; font-weight: 800; color: var(--hdv-navy); line-height: 1.2; margin: 3px 0 2px; }
.doc-sub { font-size: 11px; color: #334155; }
.doc-folio { font-size: 8.5px; color: #94a3b8; margin-top: 2px; }

.photo-grid { display: flex; gap: 6px; margin: 12px 0 4px; break-inside: avoid; }
.photo-grid img { flex: 1; width: 100%; height: 150px; object-fit: cover; border-radius: 6px; }
.photo-grid.one img { height: 200px; }
.mapa { margin: 12px 0 4px; break-inside: avoid; }
.mapa img { width: 100%; height: auto; display: block; border-radius: 6px; border: 1px solid #e2e8f0; }
.mapa-cap { font-size: 8px; color: #64748b; margin-top: 3px; }

.kpis { display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px; margin: 12px 0 4px; break-inside: avoid; }
.kpi { border: 1px solid #e2e8f0; border-radius: 6px; padding: 8px 10px; }
.kpi.hl { border-color: var(--hdv-navy); background: #f8fafc; }
.kpi-l { font-size: 7.5px; text-transform: uppercase; letter-spacing: .8px; color: #64748b; font-weight: 700; }
.kpi-v { font-size: 15px; font-weight: 800; color: var(--hdv-navy); line-height: 1.25; margin-top: 2px; }
.kpi-s { font-size: 8px; color: #64748b; margin-top: 1px; line-height: 1.3; }

.section-h { font-size: 10.5px; font-weight: 800; color: var(--hdv-navy); text-transform: uppercase; letter-spacing: 1px; margin: 16px 0 7px; padding-bottom: 3px; border-bottom: 2px solid var(--hdv-accent); break-after: avoid; }
.cols { display: flex; gap: 16px; break-inside: avoid; }
.cols > div { flex: 1; min-width: 0; }
.cols .section-h { margin-top: 14px; }

.t { width: 100%; border-collapse: collapse; font-size: 9.5px; break-inside: avoid; }
.t td { padding: 4px 6px; border-bottom: 1px solid #eef2f7; vertical-align: top; }
.t td:first-child { color: #64748b; width: 48%; font-weight: 600; }
.t td:last-child { color: #0f172a; font-weight: 700; }
.t tr:last-child td { border-bottom: none; }
.t .src { font-weight: 400; color: #94a3b8; font-size: 8px; }

p { color: #334155; font-size: 9.8px; line-height: 1.6; margin-bottom: 5px; }
strong { color: #0f172a; }

.producto { border: 1px solid #e2e8f0; border-left: 3px solid var(--hdv-navy); border-radius: 6px; padding: 10px 12px; break-inside: avoid; }
.producto-h { font-size: 12px; font-weight: 800; color: var(--hdv-navy); margin-bottom: 4px; }

.check { list-style: none; }
.check li { padding: 3px 0 3px 16px; position: relative; font-size: 9.6px; color: #334155; border-bottom: 1px solid #f1f5f9; }
.check li:last-child { border-bottom: none; }
.check li::before { content: '✓'; position: absolute; left: 0; color: #059669; font-weight: 800; }
.check li.pend::before { content: '•'; color: #94a3b8; }

.contacto { margin-top: 14px; background: var(--hdv-navy); color: #fff; border-radius: 8px; padding: 12px 16px; display: flex; justify-content: space-between; align-items: center; break-inside: avoid; }
.contacto-n { font-size: 12px; font-weight: 800; color: #fff; }
.contacto-d { font-size: 9.5px; color: rgba(255,255,255,.8); margin-top: 2px; }
.contacto-cta { font-size: 9px; text-transform: uppercase; letter-spacing: 1px; color: rgba(255,255,255,.7); text-align: right; }
.contacto-cta strong { display: block; color: #fff; font-size: 11px; letter-spacing: 0; text-transform: none; margin-top: 2px; }

.disclaimer { margin-top: 12px; font-size: 7.8px; color: #94a3b8; line-height: 1.5; break-inside: avoid; }
.page-break { break-before: page; }
</style>
</head>
<body>

{{-- ═══ PÁGINA 1 — Resumen ═══ --}}
<div class="eyebrow">Oportunidad de desarrollo · Benito Juárez, CDMX</div>
<div class="doc-title">{{ $d['titulo_publico'] }}</div>
<div class="doc-sub">{{ $d['direccion_publica'] }}{{ $d['colonia'] ? ' · Col. ' . $d['colonia'] : '' }}{{ $d['cp'] ? ' · C.P. ' . $d['cp'] : '' }}</div>
<div class="doc-folio">Folio {{ $folio }} · {{ $fecha }}{{ $d['ocultar_numero'] ? ' · Ubicación exacta al agendar visita' : '' }}</div>

@if(!empty($mapa))
<div class="mapa">
    <img src="{{ $mapa }}" alt="Zona aproximada del predio">
    <div class="mapa-cap">Zona aproximada del predio{{ $d['colonia'] ? ' · Col. ' . $d['colonia'] : '' }} — la ubicación exacta se comparte al agendar la visita.</div>
</div>
@elseif($property->photos->count())
<div class="photo-grid {{ $property->photos->count() === 1 ? 'one' : '' }}">
    @foreach($property->photos->take(3) as $photo)
        <img src="{{ storage_path('app/public/' . $photo->path) }}" alt="">
    @endforeach
</div>
@endif

<div class="kpis">
    <div class="kpi hl">
        <div class="kpi-l">Terreno</div>
        <div class="kpi-v">{{ $m2($d['terreno']) }}</div>
        <div class="kpi-s">{{ $d['frente'] ? 'Frente ' . rtrim(rtrim(number_format($d['frente'], 2), '0'), '.') . ' m' : '' }}{{ $d['fondo'] ? ' · fondo ' . ($d['fondo_aprox'] ? '~' : '') . rtrim(rtrim(number_format($d['fondo'], 1), '0'), '.') . ' m' : '' }}</div>
    </div>
    <div class="kpi hl">
        <div class="kpi-l">Zonificación</div>
        <div class="kpi-v">{{ $d['clave'] ?? '—' }}</div>
        <div class="kpi-s">{{ $d['uso'] ?? '' }}{{ $d['niveles'] ? ' · ' . $d['niveles'] . ' niveles' : '' }}</div>
    </div>
    <div class="kpi hl">
        <div class="kpi-l">Construcción máxima</div>
        <div class="kpi-v">{{ $m2($d['construible']) }}</div>
        <div class="kpi-s">Sobre nivel de banqueta</div>
    </div>
    <div class="kpi hl">
        <div class="kpi-l">Viviendas permitidas</div>
        <div class="kpi-v">{{ $d['viviendas'] ?? '—' }}</div>
        <div class="kpi-s">{{ $d['m2_por_vivienda'] ? '1 por cada ' . $d['m2_por_vivienda'] . ' m² de terreno' : '' }}</div>
    </div>
    <div class="kpi">
        <div class="kpi-l">Precio</div>
        <div class="kpi-v">{{ $d['precio'] ? $mxn($d['precio']) : 'A tratar' }}</div>
        <div class="kpi-s">{{ $d['precio_m2_terreno'] ? $mxn($d['precio_m2_terreno']) . ' por m² de terreno' : '' }}</div>
    </div>
    <div class="kpi">
        <div class="kpi-l">Incidencia del terreno</div>
        <div class="kpi-v">{{ $d['incidencia'] ? $mxn($d['incidencia']) : '—' }}</div>
        <div class="kpi-s">Por m² vendible</div>
    </div>
    <div class="kpi">
        <div class="kpi-l">m² vendibles estimados</div>
        <div class="kpi-v">{{ $m2($d['vendibles']) }}</div>
        <div class="kpi-s">{{ (int) (\App\Support\FichaPredioData::EFICIENCIA * 100) }}% de eficiencia</div>
    </div>
    <div class="kpi">
        <div class="kpi-l">Construcción actual</div>
        <div class="kpi-v">{{ $m2($d['construccion_existente']) }}</div>
        <div class="kpi-s">{{ $d['anio_existente'] ? 'Casa de ' . $d['anio_existente'] . ' · a demoler' : '' }}</div>
    </div>
</div>

<div class="cols">
    <div>
        <div class="section-h">Normativa de uso de suelo</div>
        <table class="t">
            <tr><td>Uso de suelo</td><td>{{ $d['uso'] ?? '—' }}</td></tr>
            <tr><td>Niveles máximos</td><td>{{ $d['niveles'] ?? '—' }}</td></tr>
            <tr><td>Área libre mínima</td><td>{{ $d['area_libre'] !== null ? $d['area_libre'] . '%' : '—' }}</td></tr>
            <tr><td>Desplante (COS {{ $d['cos'] ?? '—' }})</td><td>{{ $m2($d['desplante']) }}</td></tr>
            <tr><td>Construcción máxima (CUS {{ $d['cus'] ?? '—' }})</td><td>{{ $m2($d['construible']) }}</td></tr>
            <tr><td>Densidad</td><td>{{ $d['densidad'] && strtoupper($d['densidad']) !== 'NA' ? $d['densidad'] : '—' }}</td></tr>
            <tr><td>Viviendas permitidas</td><td>{{ $d['viviendas'] ?? '—' }} <span class="src">(Norma 11)</span></td></tr>
            <tr><td>Superficie mínima por vivienda</td><td>{{ $d['minimo_viv'] ? $d['minimo_viv'] . ' m²' : '—' }}</td></tr>
        </table>
    </div>
    <div>
        <div class="section-h">El terreno</div>
        <table class="t">
            @if($d['terreno_escritura'])
            <tr><td>Superficie según escritura</td><td>{{ $m2($d['terreno_escritura'], 2) }}</td></tr>
            @endif
            <tr><td>Superficie según la zonificación oficial</td><td>{{ $m2($d['terreno_seduvi'], 2) }}</td></tr>
            <tr><td>Superficie según catastro</td><td>{{ $m2($d['terreno_catastro'], 0) }}</td></tr>
            <tr><td>Frente</td><td>{{ $d['frente'] ? rtrim(rtrim(number_format($d['frente'], 2), '0'), '.') . ' m' : '—' }}</td></tr>
            <tr><td>Fondo</td><td>{{ $d['fondo'] ? ($d['fondo_aprox'] ? '~' : '') . rtrim(rtrim(number_format($d['fondo'], 1), '0'), '.') . ' m' : '—' }}{!! $d['fondo_aprox'] ? ' <span class="src">(superficie ÷ frente)</span>' : '' !!}</td></tr>
            <tr><td>Forma</td><td>{{ $d['forma'] ?? '—' }}</td></tr>
            <tr><td>Construcción existente</td><td>{{ $m2($d['construccion_existente']) }}{{ $d['anio_existente'] ? ' (' . $d['anio_existente'] . ')' : '' }}</td></tr>
            @if($d['servicios'])
            <tr><td>Servicios</td><td>{{ $d['servicios'] }}</td></tr>
            @endif
        </table>
    </div>
</div>

{{-- ═══ Proyecto, ubicación y condiciones (fluye; sin salto forzado para no dejar media hoja en blanco) ═══ --}}
<div class="section-h">Proyecto sugerido</div>
<div class="producto">
    @if($d['viviendas'] && $d['m2_por_unidad'])
    <div class="producto-h">{{ $d['viviendas'] }} departamentos de ~{{ number_format($d['m2_por_unidad'], 0) }} m² vendibles en {{ $d['niveles'] }} niveles</div>
    <p>Con la zonificación {{ $d['clave'] }} el predio admite hasta <strong>{{ number_format($d['construible'], 0) }} m²</strong> de construcción sobre nivel de banqueta (~{{ number_format($d['vendibles'], 0) }} m² vendibles), limitados por la densidad a <strong>{{ $d['viviendas'] }} viviendas</strong>. El producto natural es de departamentos amplios —familias y compradores que buscan metros en la colonia— o una mezcla de unidades con un penthouse con roof garden. El estacionamiento puede resolverse en sótano, que no computa en la construcción máxima (sujeto a proyecto y a la Norma 17).</p>
    @else
    <p>Con la zonificación {{ $d['clave'] ?? 'vigente' }} el predio admite hasta <strong>{{ $m2($d['construible']) }}</strong> de construcción sobre nivel de banqueta.</p>
    @endif
    @if($d['ventas'])
    <table class="t" style="margin-top:6px;">
        <tr><td>Precio de venta de referencia (obra nueva)</td><td>{{ $mxn($d['precio_venta_m2']) }}/m² <span class="src">({{ $d['precio_venta_fuente'] }})</span></td></tr>
        @if($d['obra_nueva_rango'])
        <tr><td>Obra nueva en la zona</td><td>{{ $mxn($d['obra_nueva_rango'][0]) }} a {{ $mxn($d['obra_nueva_rango'][1]) }}/m²</td></tr>
        @endif
        <tr><td>Ventas estimadas del proyecto</td><td>{{ $mxn($d['ventas']) }}</td></tr>
        @if($d['incidencia'])
        <tr><td>Incidencia del terreno sobre ventas</td><td>{{ $d['incidencia_pct'] }}% <span class="src">({{ $mxn($d['incidencia']) }} por m² vendible)</span></td></tr>
        @endif
    </table>
    @endif
</div>

<div class="cols">
    <div>
        <div class="section-h">Ubicación y entorno</div>
        <p><strong>{{ $d['direccion_publica'] }}{{ $d['colonia'] ? ', Col. ' . $d['colonia'] : '' }}</strong>, alcaldía Benito Juárez.</p>
        @if($d['entorno'])
        <p>{!! nl2br(e($d['entorno'])) !!}</p>
        @endif
        @if($d['ocultar_numero'])
        <p style="font-size:8.8px;color:#64748b;">La ubicación exacta, la cuenta catastral y la ficha oficial de zonificación se comparten al agendar la visita.</p>
        @endif
        @if($d['restricciones'])
        <p><strong>Restricciones:</strong> {{ $d['restricciones'] }}</p>
        @endif
        @if($d['colindancias'])
        <p><strong>Colindancias:</strong> {{ $d['colindancias'] }}</p>
        @endif
    </div>
    <div>
        <div class="section-h">Documentación y situación legal</div>
        <ul class="check">
            <li class="{{ $d['tiene_escritura'] ? '' : 'pend' }}">Escritura {{ $d['tiene_escritura'] ? 'disponible para revisión' : 'por confirmar' }}</li>
            {{-- ✓ solo con el certificado subido; sin él, lo que dijo el propietario queda "por confirmar" (2026-11-29) --}}
            @if($d['cert_gravamen'])
            <li>Libre de gravamen (certificado disponible para revisión)</li>
            @elseif($d['libre_gravamen'] === false)
            <li class="pend">Con gravamen — detalles al solicitarlos</li>
            @elseif($d['libre_gravamen'])
            <li class="pend">Libre de gravamen según el propietario; certificado por confirmar</li>
            @else
            <li class="pend">Libertad de gravamen por confirmar</li>
            @endif
            <li class="{{ $d['tiene_predial'] ? '' : 'pend' }}">Predial {{ $d['tiene_predial'] ? 'disponible para revisión' : 'por confirmar' }}</li>
            @if($d['tiene_seduvi'])
            <li>Zonificación verificada en el visor oficial (CiudadMX){{ $d['seduvi_fecha'] ? ' (' . \Carbon\Carbon::parse($d['seduvi_fecha'])->format('d/m/Y') . ')' : '' }}</li>
            @endif
        </ul>
        @if($d['situacion_legal'])
        <p style="margin-top:5px;">{{ $d['situacion_legal'] }}</p>
        @endif
    </div>
</div>

<div class="section-h">Condiciones de la operación</div>
<table class="t">
    <tr><td>Precio de salida</td><td>{{ $d['precio'] ? $mxn($d['precio']) . ' MXN' : 'A tratar' }}</td></tr>
    <tr><td>Esquemas que considera el propietario</td><td>{{ $d['esquemas'] ? implode(' · ', $d['esquemas']) : 'A platicar con el propietario' }}</td></tr>
    <tr><td>Representación</td><td>Home del Valle, en exclusiva</td></tr>
    <tr><td>Visitas</td><td>Con cita, coordinadas por Home del Valle</td></tr>
</table>

<div class="contacto">
    <div>
        <div class="contacto-n">{{ $d['agente_nombre'] }}</div>
        <div class="contacto-d">Home del Valle Bienes Raíces{{ $d['agente_tel'] ? ' · WhatsApp ' . $d['agente_tel'] : '' }}{{ $d['agente_email'] ? ' · ' . $d['agente_email'] : '' }}</div>
    </div>
    <div class="contacto-cta">Siguiente paso<strong>Agendar visita al predio</strong></div>
</div>

<div class="disclaimer">
    Fuentes: zonificación oficial de la Ciudad de México, publicada por la Secretaría de Desarrollo Urbano y Vivienda (SEDUVI), hoy Secretaría de Planeación, Ordenamiento Territorial y Coordinación Metropolitana (consulta de divulgación de uso de suelo por predio) y Catastro de la Ciudad de México (padrón 2021), publicados en sig.cdmx.gob.mx. Esta consulta no produce efectos jurídicos; para efectos legales se requiere el Certificado Único de Zonificación de Uso del Suelo.
    Construcción máxima = terreno × (1 − área libre) × niveles; m² vendibles con {{ (int) (\App\Support\FichaPredioData::EFICIENCIA * 100) }}% de eficiencia. Las cifras de proyecto y ventas son estimaciones de referencia, sujetas a restricciones particulares del predio, normas de ordenación y proyecto ejecutivo, y no constituyen avalúo.
    Documento confidencial para uso exclusivo del destinatario. Folio {{ $folio }}.
</div>

</body>
</html>
