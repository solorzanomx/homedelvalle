@php include(resource_path('views/pdf/_brand_data.php')); @endphp
{{-- Guías para leads (docs/funcionalidades/herencias-seguimiento.md). Mismo formato que la guía «Herencia sin testamento»
     (pdf/guia-intestado). Contenido general de orientación: los puntos que cambian por caso van como «tu notario te indicará».
     Una guía nueva se ofrece a los leads solo después de que Alejandro la marca como validada (Leads → Guías). --}}
@php
    $tel = $siteSetting?->whatsapp_number ?: $siteSetting?->contact_phone;
    $mail = $siteSetting?->contact_email;
@endphp
<!DOCTYPE html>
<html lang="es"><head><meta charset="UTF-8"><title>@yield('titulo') · Home del Valle</title>
<style>
{!! $brandCssVars !!}
{!! $brandFontB64 ? "@font-face { font-family: 'Inter'; src: url(data:font/woff2;base64,{$brandFontB64}) format('woff2'); }" : '' !!}
* { box-sizing: border-box; }
body { margin: 0; font-family: 'Inter', Arial, sans-serif; color: #1e293b; font-size: 10.4px; line-height: 1.47; }
.pagina { width: 816px; height: 1056px; overflow: hidden; padding: 0 0 34px; position: relative; page-break-after: always; }
.pagina:last-child { page-break-after: auto; }
.franja { background: var(--hdv-navy); color: #fff; padding: 20px 52px 16px; }
.franja h1 { font-size: 24px; margin: 4px 0 3px; line-height: 1.12; }
.franja .k { font-size: 9px; letter-spacing: 2px; text-transform: uppercase; opacity: .6; }
.cuerpo { padding: 10px 52px 0; }
h2 { font-size: 13px; color: var(--hdv-navy); margin: 12px 0 5px; display: flex; align-items: center; gap: 8px; }
h2 .n { display: inline-flex; width: 22px; height: 22px; border-radius: 50%; background: var(--hdv-accent); color: #fff; font-size: 11px; align-items: center; justify-content: center; flex-shrink: 0; }
.dos { display: flex; gap: 12px; }
.tarjeta { flex: 1; border: 1px solid #e2e8f0; border-radius: 10px; padding: 8px 11px; }
.tarjeta.azul { background: #eff6ff; border-color: #bfdbfe; }
.tarjeta b.t { display: block; font-size: 11.5px; color: var(--hdv-navy); margin-bottom: 3px; }
ol, ul { margin: 4px 0; padding-left: 18px; }
li { margin-bottom: 2.5px; }
.check li { list-style: none; margin-left: -18px; }
.check li:before { content: "☐  "; color: var(--hdv-accent); font-weight: 700; }
.nota { font-size: 9.6px; color: #475569; }
.pie { position: absolute; bottom: 16px; left: 52px; right: 52px; font-size: 8px; color: #94a3b8; border-top: 1px solid #e2e8f0; padding-top: 6px; display: flex; justify-content: space-between; }
.cta { background: var(--hdv-navy); color: #fff; border-radius: 12px; padding: 11px 15px; margin-top: 12px; }
.cta b { font-size: 13px; }
</style></head><body>
<div class="pagina">
    <div class="franja">
        @if($brandLogoSrcLight)<img src="{{ $brandLogoSrcLight }}" style="height:26px;">@else<div style="font-weight:700;letter-spacing:1px;">HOME DEL VALLE</div>@endif
        <div class="k" style="margin-top:10px;">Guía práctica · Ciudad de México</div>
        <h1>@yield('h1')</h1>
        <div style="font-size:11.5px;opacity:.8;">@yield('subtitulo')</div>
    </div>
    <div class="cuerpo">
        @yield('contenido')
        <div class="cta">
            <b>@yield('cta_titulo', 'Cada caso tiene sus particularidades.')</b>
            <div style="font-size:10.5px;opacity:.9;margin-top:3px;">@yield('cta_texto', 'Esta guía te da el panorama; tu notario revisará tus documentos y te dirá exactamente qué sigue. Si quieres, te recomendamos uno de confianza.')</div>
            <div style="font-size:11px;margin-top:8px;">Home del Valle · Especialistas en Benito Juárez @if($tel) · WhatsApp {{ $tel }} @endif @if($mail) · {{ $mail }} @endif · homedelvalle.mx</div>
        </div>
    </div>
    <div class="pie"><span>Home del Valle · @yield('titulo') · Guía práctica</span><span>Información general con fines de orientación; no sustituye la asesoría de un notario.</span></div>
</div>
</body></html>
