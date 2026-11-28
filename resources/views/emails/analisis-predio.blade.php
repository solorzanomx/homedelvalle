@php
    $n = fn ($v) => $v !== null && $v !== '' ? number_format((float) $v) : null;
    $filas = $a ? array_filter([
        'Zonificación' => $a['clave'] ?? null,
        'Terreno' => $n($a['terreno'] ?? null) ? $n($a['terreno']) . ' m²' : null,
        'm² que se pueden construir' => $n($a['construible'] ?? null) ? $n($a['construible']) . ' m²' : null,
        'Departamentos que permite' => ($a['viviendas'] ?? null) ? $a['viviendas'] . ' viviendas' : null,
        'Construcción actual' => $n($a['existente'] ?? null) ? $n($a['existente']) . ' m²' . (($a['anio'] ?? null) ? ' (de ' . $a['anio'] . ')' : '') : null,
        'Se podría construir' => ($a['multiplo'] ?? null) ? $a['multiplo'] . ' veces lo que hay hoy' : null,
    ]) : [];
    $nombreCorto = \Illuminate\Support\Str::of($nombre)->trim()->explode(' ')->first();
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
            <p style="margin:0 0 16px;font-size:15px;line-height:1.6">Este es el análisis de tu predio en <strong>{{ $a['direccion'] }}</strong>, {{ $a['colonia'] }}, con datos de SEDUVI y catastro:</p>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border:1px solid #e5e7eb;border-radius:8px;font-size:14px">
                @foreach($filas as $k => $v)
                    <tr>
                        <td style="padding:10px 14px;border-bottom:1px solid #f1f5f9;color:#6b7280">{{ $k }}</td>
                        <td style="padding:10px 14px;border-bottom:1px solid #f1f5f9;font-weight:bold;text-align:right">{{ $v }}</td>
                    </tr>
                @endforeach
            </table>
            <p style="margin:16px 0 0;padding:12px 14px;background:#ecfdf5;border-radius:8px;font-size:14px;font-weight:bold;color:#065f46">{{ \App\Support\AnalisisPredio::etiquetaNivel($a['nivel'] ?? 'sin_datos') }}</p>
        @else
            <p style="margin:0 0 16px;font-size:15px;line-height:1.6">No encontramos tu dirección en la base de SEDUVI. La revisamos a mano con la cuenta catastral y te escribimos con el análisis.</p>
        @endif

        <p style="margin:20px 0 0;font-size:15px;line-height:1.6">Lo que falta es el <strong>valor como terreno</strong>: depende del frente, la forma del predio y lo que buscan hoy las constructoras de nuestra cartera. Lo calculamos contigo, sin costo y sin compromiso.</p>

        @if($waUrl)
            <p style="margin:24px 0 0;text-align:center"><a href="{{ $waUrl }}" style="display:inline-block;background:#059669;color:#ffffff;text-decoration:none;font-weight:bold;padding:14px 22px;border-radius:10px;font-size:15px">Quiero saber cuánto vale como terreno</a></p>
        @endif
        <p style="margin:16px 0 0;text-align:center;font-size:13px"><a href="{{ $reporteUrl }}" style="color:#2563eb">Ver mi análisis en línea</a> · Folio {{ $folio }}</p>

        <p style="margin:24px 0 0;font-size:12px;color:#9ca3af;line-height:1.5">Datos informativos de SEDUVI y catastro de Benito Juárez; no sustituyen el Certificado Único de Zonificación. Recibiste este correo porque analizaste tu predio en homedelvalle.mx.</p>
    </td></tr>
</table>
</td></tr>
</table>
</body>
</html>
