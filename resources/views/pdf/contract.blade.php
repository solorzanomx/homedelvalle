@php include(resource_path('views/pdf/_brand_data.php')); @endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>{{ $contract->title }}</title>
<style>
@include('pdf._contract_style')
/* ---- Diseño de impresión (2026-12-29, docs/funcionalidades/contrato-arrendamiento-2027.md): texto negro a 10.5 pt,
   sin la franja lateral de las cláusulas, títulos de sección con línea fina, firmas con espacio real, marca BORRADOR
   solo en las versiones de revisión. Solo el PDF: la vista de edición conserva _contract_style tal cual. ---- */
body { font-family: 'Inter', Arial, sans-serif; color: #111; font-size: 10.5pt; line-height: 1.45; }
p, .litem { color: #111; font-size: 10.5pt; line-height: 1.45; margin-bottom: 2.2mm; text-align: justify; hyphens: auto; }
.litem::before { font-size: 10.5pt; }
.titulo-doc { text-align: center; font-size: 13pt; font-weight: 700; letter-spacing: 2px; color: var(--hdv-navy, #09294D); margin: 1mm 0 7mm; text-transform: uppercase; }
.titulo-doc span { display: block; font-size: 9pt; font-weight: 400; letter-spacing: 4px; margin-top: 1.5mm; }
.apertura { margin: 0 0 6mm; }
.section-title, .section-title.first { font-size: 10.5pt; font-weight: 700; letter-spacing: 4px; color: #09294D; margin: 7mm 0 4mm; padding-bottom: 2mm; border-bottom: .75pt solid #2588C6; }   /* líneas = azul del logo; títulos = marino */
.clause-block { margin: 0 0 4mm; padding: 0; border-left: 0; page-break-inside: auto; }
.clause-block .ctitle { font-size: 9.5pt; font-weight: 700; color: #09294D; letter-spacing: .4px; margin-bottom: 1.2mm; page-break-after: avoid; }
.notif-table, .notif-table td:last-child { color: #111; font-size: 10pt; }
.cierre { page-break-inside: avoid; }
.firmas { display: flex; flex-wrap: wrap; justify-content: space-between; margin-top: 12mm; }
.firmas .f { width: 46%; margin-bottom: 14mm; text-align: center; }
.firmas .l { border-top: .6pt solid #111; margin-top: 18mm; padding-top: 1.5mm; font-size: 9pt; font-weight: 700; }
.firmas .r { font-size: 7.5pt; letter-spacing: 2px; color: #4E5E6C; margin-top: .6mm; text-transform: uppercase; }
.borrador { position: fixed; top: 42%; left: 0; width: 100%; text-align: center; transform: rotate(-35deg); font-size: 92pt; font-weight: 700; letter-spacing: 12px; color: rgba(9, 41, 77, .055); z-index: -1; }
</style>
</head>
<body>

{{-- La carátula de la hoja 2 (título, folio, cajas de partes y tabla) se quitó el 2026-12-29: la portada
     (pdf/contract-portada, PortadaContrato) ya lo dice. Se queda SOLO el párrafo de apertura («… que celebran, por una
     parte, …»): es parte del contrato. --}}
@php
    $caratulaClause = $clauses->where('section', 'caratula')->first();
    $apertura = null;
    if ($caratulaClause && preg_match_all('#<p>.*?</p>#s', (string) $caratulaClause['body'], $pp)) {
        $apertura = end($pp[0]);
    }
@endphp
@if(!empty($borrador))<div class="borrador">BORRADOR</div>@endif
<div class="titulo-doc">{{ $isSale ? 'Contrato de promesa de compraventa' : 'Contrato de arrendamiento' }}@if(!empty($subtitulo))<span>{{ $subtitulo }}</span>@endif</div>
<div class="apertura">
@if($apertura)
    {!! $apertura !!}
@else
    <p>{{ $contract->title }} que celebran, por una parte, {{ $vendedorNombre }}, por su propio derecho, a quien en lo sucesivo se le denominará &ldquo;{{ $vendedorLabel }}&rdquo;; y por la otra parte, {{ $compradorNombre }}, por su propio derecho, a quien en lo sucesivo se le denominará &ldquo;{{ $compradorLabel }}&rdquo;; y a ambos conjuntamente como &ldquo;LAS PARTES&rdquo;, quienes manifiestan su voluntad de obligarse y sujetan el presente contrato al tenor de las declaraciones y cláusulas contenidas en las páginas siguientes.</p>
@endif
</div>

@php
    $declaraciones = $clauses->where('section', 'declaracion')->values();
    $clausulas = $clauses->where('section', 'clausula')->values();
    $firma = $clauses->where('section', 'firma')->first();
    // Quién firma: en venta FirmasContrato; en renta arrendador, arrendatario, aval/obligado y cónyuge del aval
    $firmantes = ! empty($firmas) ? $firmas : array_values(array_filter([
        [$vendedorLabel, $vendedorNombre], [$compradorLabel, $compradorNombre],
        ! empty($terceroNombre) ? [$terceroLabel, $terceroNombre] : null,
        ! empty($conyugeNombre) ? ['Cónyuge del aval', $conyugeNombre] : null,
    ]));
@endphp
@if($declaraciones->isNotEmpty())
<div class="section-title first">Declaraciones</div>
@foreach($declaraciones as $c)
<div class="clause-block"><span class="ctitle">{{ $c['title'] }}</span>{!! $c['body'] !!}</div>
@endforeach
@endif

@if($clausulas->isNotEmpty())
<div class="section-title">Cláusulas</div>
@foreach($clausulas->slice(0, -1) as $c)
<div class="clause-block"><span class="ctitle">{{ $c['title'] }}</span>{!! $c['body'] !!}</div>
@endforeach
@endif

{{-- La última cláusula va con las firmas: nunca una hoja con solo firmas que pudiera pegarse a otro texto --}}
<div class="cierre">
@if($clausulas->isNotEmpty())
@php $ultima = $clausulas->last(); @endphp
<div class="clause-block"><span class="ctitle">{{ $ultima['title'] }}</span>{!! $ultima['body'] !!}</div>
@endif
@if($firma)
<div class="clause-block">{!! $firma['body'] !!}</div>
@endif
<div class="firmas">
@foreach($firmantes as [$rolF, $nombreF])
    <div class="f"><div class="l">{{ $nombreF ?: '______________________________' }}</div><div class="r">{{ $rolF }}</div></div>
@endforeach
</div>
</div>

</body>
</html>
