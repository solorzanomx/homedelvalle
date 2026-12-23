{{--
    Correo de "Analiza tu predio": RESUMEN, no el análisis completo (decisión de Alejandro 2026-11-28).
    El correo es permanente y se reenvía: lleva zonificación, departamentos, m² construibles y «veces lo construido» como
    ESTIMADO PRELIMINAR (2026-12-21, lead 386: «no contiene mucha información»); sin dirección. NUNCA pesos.
    Su trabajo es confirmar que el correo es real y provocar la conversación. NUNCA pesos.
--}}
@php
    $nombreCorto = \Illuminate\Support\Str::of($nombre)->trim()->explode(' ')->first();
    $nivel = $a['nivel'] ?? 'sin_datos';
    $conPotencial = in_array($nivel, ['alto', 'medio'], true);
@endphp
<!DOCTYPE html>
<html lang="es">
<body style="margin:0;padding:0;background:#f4f6f9;font-family:Arial,Helvetica,sans-serif;color:#1f2937">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f9;padding:24px 0">
<tr><td align="center">
<table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;width:100%;background:#ffffff;border-radius:12px;overflow:hidden">
    <tr><td style="background:#0c1a2e;padding:20px 28px;color:#ffffff;font-size:18px;font-weight:bold">Home del Valle</td></tr>
    <tr><td style="padding:28px">
        <p style="margin:0 0 12px;font-size:16px">Hola {{ $nombreCorto }},</p>
        @if($a)
            <p style="margin:0 0 16px;font-size:15px;line-height:1.6">Gracias por analizar tu predio en <strong>{{ $a['colonia'] }}</strong>. Este es el resumen:</p>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e5e7eb;border-radius:8px;font-size:14px">
                <tr>
                    <td style="padding:10px 14px;border-bottom:1px solid #f1f5f9;color:#6b7280">Zonificación</td>
                    <td style="padding:10px 14px;border-bottom:1px solid #f1f5f9;font-weight:bold;text-align:right">{{ $a['clave'] ?? 'Por confirmar' }}</td>
                </tr>
                @if($conPotencial && ($a['viviendas'] ?? null))
                <tr>
                    <td style="padding:10px 14px;border-bottom:1px solid #f1f5f9;color:#6b7280">Departamentos (estimado)</td>
                    <td style="padding:10px 14px;border-bottom:1px solid #f1f5f9;font-weight:bold;text-align:right">hasta {{ $a['viviendas'] }}</td>
                </tr>
                @endif
                @if($conPotencial && ($a['construible'] ?? null))
                <tr>
                    <td style="padding:10px 14px;border-bottom:1px solid #f1f5f9;color:#6b7280">Construcción que permite (estimado)</td>
                    <td style="padding:10px 14px;border-bottom:1px solid #f1f5f9;font-weight:bold;text-align:right">{{ number_format((float) $a['construible']) }} m²</td>
                </tr>
                @endif
                @if($conPotencial && ($a['multiplo'] ?? null) && (float) $a['multiplo'] >= 1.5)
                <tr>
                    <td style="padding:10px 14px;border-bottom:1px solid #f1f5f9;color:#6b7280">Frente a lo construido hoy</td>
                    <td style="padding:10px 14px;border-bottom:1px solid #f1f5f9;font-weight:bold;text-align:right">{{ $a['multiplo'] }} veces</td>
                </tr>
                @endif
                <tr>
                    <td style="padding:10px 14px;color:#6b7280">Potencial</td>
                    <td style="padding:10px 14px;font-weight:bold;text-align:right">{{ \App\Support\AnalisisPredio::etiquetaNivel($nivel) }}</td>
                </tr>
            </table>
            <p style="margin:14px 0 0;padding:12px 14px;background:#fffbeb;border-radius:8px;font-size:13px;line-height:1.5;color:#92400e">
                <strong>Es un estimado preliminar</strong> con la zonificación oficial (antes SEDUVI) y el catastro. Lo que tu predio permite de verdad depende del frente, la forma del terreno y sus restricciones: eso lo confirmamos en la revisión.
            </p>
        @else
            <p style="margin:0 0 16px;font-size:15px;line-height:1.6">No encontramos tu dirección en la base oficial de zonificación. La revisamos a mano con la cuenta catastral y te escribimos con el análisis.</p>
        @endif

        <p style="margin:20px 0 6px;font-size:15px;font-weight:bold">En la revisión de tu predio (sin costo ni compromiso) te entregamos:</p>
        <ul style="margin:0;padding-left:20px;font-size:14px;line-height:1.7">
            <li>La confirmación de lo que permite tu predio.</li>
            <li>La ficha técnica con la ficha oficial de zonificación.</li>
            <li>Cuánto vale como terreno y qué buscan hoy las constructoras en tu colonia.</li>
            <li>Tus opciones: venta de contado o a cambio de departamentos.</li>
        </ul>

        <p style="margin:18px 0 0;font-size:14px;line-height:1.6">Te contactamos en menos de 24 horas hábiles para platicarlo <strong>por llamada, videollamada o en persona</strong>, como prefieras. Si quieres adelantarte, escríbenos:</p>
        @if($waUrl)
            <p style="margin:24px 0 0;text-align:center"><a href="{{ $waUrl }}" style="display:inline-block;background:#059669;color:#ffffff;text-decoration:none;font-weight:bold;padding:14px 22px;border-radius:10px;font-size:15px">Quiero mi revisión por WhatsApp</a></p>
        @endif
        <p style="margin:16px 0 0;text-align:center;font-size:13px"><a href="{{ $reporteUrl }}" style="color:#2563eb">Ver mi análisis completo en línea</a> · Folio {{ $folio }}</p>

        <p style="margin:24px 0 0;font-size:12px;color:#9ca3af;line-height:1.5">No sustituye el Certificado Único de Zonificación. Recibiste este correo porque analizaste tu predio en homedelvalle.mx.</p>
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
