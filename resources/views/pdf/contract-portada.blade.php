{{-- Portada de todo contrato (2026-12-29, demo aprobado por Alejandro): logo una sola vez con el eslogan, el contrato al
     centro (tipo, apellidos de las partes, vigencia, inmueble, folio/versión/fecha), asesor responsable y Home del Valle
     abajo; sin franjas a la orilla (se cortan al imprimir). Datos: App\Support\Contratos\PortadaContrato. Hoja sola,
     sin márgenes de Browsershot ni encabezado/rúbricas; ContractService::conPortada la une antes del cuerpo.
     Nunca pegar una directiva a una palabra («Valle@if» no es directiva). --}}
@php $inter = is_file(resource_path('fonts/inter-latin.woff2')) ? base64_encode(file_get_contents(resource_path('fonts/inter-latin.woff2'))) : null; @endphp
<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><style>
@if($inter)
@font-face { font-family: 'Inter'; font-weight: 100 900; src: url('data:font/woff2;base64,{{ $inter }}') format('woff2'); }
@endif
@page { size: 215.9mm 279.4mm; margin: 0; }
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: 'Inter', Arial, sans-serif; color: #111827; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
.hoja { width: 215.9mm; height: 279.4mm; padding: 22mm 22mm 20mm 25mm; display: flex; flex-direction: column; overflow: hidden; }
.marca { text-align: center; }
.marca img { width: 58mm; }
.marca .lema { margin-top: 3.5mm; font-size: 8pt; letter-spacing: 2.5px; color: #09294D; text-transform: uppercase; }
.raya { border-top: .75pt solid #2588C6; width: 30mm; margin: 9mm auto 0; }
.centro { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; }
.tipo1 { font-size: 15pt; letter-spacing: 6px; color: #09294D; }
.tipo2 { margin-top: 2mm; font-size: 30pt; font-weight: 700; letter-spacing: 2px; color: #09294D; }
.partes { margin-top: 14mm; font-size: 15pt; font-weight: 700; letter-spacing: 1px; padding: 0 4mm; }
.partes.dos { margin-top: 0; }
.entre { font-size: 9pt; letter-spacing: 3px; color: #4E5E6C; margin: 2.5mm 0; }
.vigencia { margin-top: 9mm; font-size: 12pt; letter-spacing: 4px; color: #2588C6; }
.inmueble { margin-top: 16mm; }
.inmueble .et { font-size: 7.5pt; letter-spacing: 3px; color: #4E5E6C; margin-bottom: 2mm; }
.inmueble .calle { font-size: 13pt; font-weight: 700; }
.inmueble .col { font-size: 11pt; color: #374151; margin-top: 1mm; }
.control { margin-top: 12mm; font-size: 8pt; color: #4E5E6C; letter-spacing: .5px; white-space: pre; }
.pie { border-top: .75pt solid #2588C6; padding-top: 5mm; display: flex; justify-content: space-between; font-size: 8.5pt; color: #374151; line-height: 1.55; }
.pie .t { font-size: 7pt; letter-spacing: 2.5px; color: #09294D; font-weight: 700; margin-bottom: 1mm; }
.pie .n { font-weight: 700; color: #111827; }
.pie .d { text-align: right; }
</style></head><body><div class="hoja">
<div class="marca">
    @if(is_file($d['logo']))<img src="data:image/jpeg;base64,{{ base64_encode(file_get_contents($d['logo'])) }}" alt="Home del Valle">@endif
    <div class="lema">Pocos inmuebles · Más control · Mejores resultados</div>
    <div class="raya"></div>
</div>
<div class="centro">
    <div class="tipo1">{{ $d['tipo'][0] }}</div>
    <div class="tipo2">{{ $d['tipo'][1] }}</div>
    @foreach($d['partes'] as $i => $parte)
        @if($i > 0)<div class="entre">Y</div>@endif
        <div class="partes {{ $i > 0 ? 'dos' : '' }}">{{ $parte }}</div>
    @endforeach
    @if($d['vigencia'])<div class="vigencia">VIGENCIA {{ $d['vigencia'] }}</div>@endif
    @if($d['calle'])
    <div class="inmueble">
        <div class="et">INMUEBLE</div>
        <div class="calle">{{ $d['calle'] }}</div>
        <div class="col">{{ implode(' · ', array_filter([$d['colonia'], $d['ciudad']])) }}</div>
    </div>
    @endif
    @if(! empty($d['control']))<div class="control">{{ $d['control'] }}</div>@endif
</div>
<div class="pie">
    <div>
        @if($d['asesor'])
        <div class="t">ASESOR RESPONSABLE</div>
        <div class="n">{{ $d['asesor']['nombre'] }}</div>
        <div>{{ implode(' · ', array_filter([$d['asesor']['telefono'], $d['asesor']['correo']])) }}</div>
        @endif
    </div>
    <div class="d">
        <div class="t">HOME DEL VALLE</div>
        @if($d['hdv']['telefono'])<div class="n">{{ $d['hdv']['telefono'] }}</div>@endif
        <div>{{ $d['hdv']['correo'] }} · {{ $d['hdv']['web'] }}</div>
    </div>
</div>
</div></body></html>
