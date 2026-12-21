@php
$proposicion = '
<p>El arrendamiento comercial tiene sus propias reglas: plazos más largos, garantías corporativas, ajustes anuales pactados y cláusulas de uso específico. <strong>Un contrato bien estructurado puede darte ingresos estables por 5 a 10 años sin fricción.</strong></p>

<p>Buscamos al arrendatario calificado según el <strong>giro comercial más compatible</strong> con tu inmueble, la zonificación y las restricciones de uso de suelo — protegiendo el valor de tu propiedad a largo plazo.</p>

<ul class="blist">
    <li><strong>Análisis de uso de suelo y giros permitidos</strong> — verificamos la zonificación antes de buscar: giro correcto, sin problemas futuros.</li>
    <li><strong>Búsqueda segmentada por perfil de negocio</strong> — seleccionamos el arrendatario ideal según el tipo de inmueble, no el primero en responder.</li>
    <li><strong>Contratos comerciales 3–10 años</strong> con ajustes INPC + spread anual pactado y penalidades claras por abandono anticipado.</li>
    <li><strong>Garantía corporativa o fianza afianzadora</strong> de primer nivel — no solo un aval personal.</li>
    <li><strong>Revisión de uso permitido y restricciones operativas</strong> — blindaje frente a negocios incompatibles con el inmueble o la zona.</li>
    <li><strong>Seguimiento activo durante toda la vigencia</strong> — no desaparecemos después de firmar el contrato.</li>
</ul>

<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px;margin:12px 0;">
    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px 12px;">
        <div style="font-size:17px;margin-bottom:4px;">' . view('pdf._icono', ['n' => 'utensils'])->render() . '</div>
        <div style="font-size:10.5px;font-weight:700;color:#0d1d35;">Restaurantes y alimentos</div>
        <div style="font-size:9.5px;color:#64748b;margin-top:3px;line-height:1.45;">Alta demanda en BJ · Plazos 5+ años · Buena garantía corporativa</div>
    </div>
    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px 12px;">
        <div style="font-size:17px;margin-bottom:4px;">' . view('pdf._icono', ['n' => 'building'])->render() . '</div>
        <div style="font-size:10.5px;font-weight:700;color:#0d1d35;">Oficinas corporativas</div>
        <div style="font-size:9.5px;color:#64748b;margin-top:3px;line-height:1.45;">Renta premium · Alta solvencia · Contratos 3–7 años</div>
    </div>
    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px 12px;">
        <div style="font-size:17px;margin-bottom:4px;">' . view('pdf._icono', ['n' => 'bag'])->render() . '</div>
        <div style="font-size:10.5px;font-weight:700;color:#0d1d35;">Retail y servicios</div>
        <div style="font-size:9.5px;color:#64748b;margin-top:3px;line-height:1.45;">Flujo constante · Alta visibilidad · Cláusulas variables por giro</div>
    </div>
</div>
';
@endphp
@include('pdf.presentations._layout')
