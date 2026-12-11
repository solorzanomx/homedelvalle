<!DOCTYPE html>
{{-- «¿Qué compradores acepta?» suelto para el dueño (usted). docs/funcionalidades/compradores-que-acepta.md --}}
<html lang="es"><head><meta charset="utf-8">
@php
    include resource_path('views/pdf/_brand_data.php');
@endphp
<style>
    {!! $brandCssVars !!}
    @if($brandFontB64)
    @font-face { font-family: 'Inter'; src: url(data:font/woff2;base64,{{ $brandFontB64 }}) format('woff2'); font-weight: 100 900; }
    @endif
    @page { size: 215.9mm 279.4mm; margin: 0; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: 'Inter', Arial, sans-serif; color: #1f2937; font-size: 10pt; line-height: 1.5; }
    .hoja { width: 215.9mm; height: 279.4mm; padding: 12mm 16mm 18mm; position: relative; overflow: hidden; }
    .top { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid var(--hdv-navy); padding-bottom: 4mm; margin-bottom: 5mm; }
    .top img { height: 11mm; }
    .top .meta { font-size: 8.5pt; color: #6b7280; text-align: right; }
    h2 { font-size: 15pt; color: var(--hdv-navy); margin: 0 0 1mm; font-weight: 800; }
    .sub { color: #4b5563; font-size: 9.5pt; margin: 0 0 3mm; }
    .pie { position: absolute; left: 18mm; right: 18mm; bottom: 8mm; font-size: 7.3pt; color: #9ca3af; border-top: 1px solid #e5e7eb; padding-top: 2mm; }
</style></head><body>
<div class="hoja">
    <div class="top"><div>@if($brandLogoSrc)<img src="{{ $brandLogoSrc }}" alt="Home del Valle">@else<strong>{{ $brandLogoFallback }}</strong>@endif</div>
        <div class="meta">{{ now()->locale('es')->isoFormat('D [de] MMMM [de] YYYY') }}<br>{{ $p->address ?: $p->title }}</div></div>
    <h2>¿Qué compradores acepta y qué necesita tener listo?</h2>
    <p class="sub">Para que, cuando llegue el comprador, la venta no se detenga por un documento. ✓ = ya lo tenemos · Falta = hay que conseguirlo.</p>
    @include('pdf._requisitos-compradores', ['rcProp' => $p, 'rcUsted' => true])
    <div class="pie">Información general para preparar la venta; cada institución y banco puede pedir documentos adicionales y cambia sus procesos. Los impuestos los calcula el notario. Home del Valle · Heriberto Frías 903-A, Col. del Valle, Benito Juárez, CDMX · Aviso de privacidad: homedelvalle.mx/legal/aviso-de-privacidad</div>
</div>
</body></html>
